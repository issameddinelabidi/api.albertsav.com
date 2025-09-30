<?php

namespace Nx\RestAPI {

    class DBReflection {

        protected $tables = [];
        protected $name;
        public $filter = [];



        public function __construct(\PDO $db, $database, Array $blacklist = []) {
            $this->name = $database;

            $stmt = $db->prepare("SELECT TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = :db");

            $stmt->execute(['db' => $database]);
            $stmt->setFetchMode(\PDO::FETCH_ASSOC);

            foreach($stmt as $row) {
                $bl = [];
                if(isset($blacklist[$row['table_name']])) {
                    $bl = $blacklist[$row['table_name']];
                }

                if(isset($blacklist["*"])) {
                    $bl = array_merge($bl, $blacklist["*"]);
                }

                $this->tables[$row['table_name']] = new DBTable($db, $database, $row['table_name'], $bl);
            }
        }



        public function toSquiDB() {
            $zip = new \ZipArchive();
            $filename = tempnam("/tmp", "squidb_");

            if ($zip->open($filename, \ZipArchive::CREATE)!==TRUE) {
                exit("Impossible d'ouvrir le fichier <$filename>\n");
            }

            foreach($this->tables as $name => $table) {
                $zip->addFromString($table->camelCase() ."Spec.java", $table->toSquiDB());
            }

            $zip->close();
            return $filename;
        }



        public function toSqlite() {
            $st = "";

            foreach($this->tables as $name => $table) {
                if(empty($this->filter) || in_array($name, $this->filter)) {
                    $st .= $table->toSqlite() ."\n";
                }
            }

            return $st;
        }



        public function toSwagger($modelsNS = "", $auth_class = null, $upload_class = null) {
            $specs_dir = __DIR__ .'/../../.specs';
            if(! file_exists($specs_dir)) {
                mkdir($specs_dir, 0777, true);
            }

            if(file_exists($specs_dir ."/version")) {
              $version = (int) file_get_contents($specs_dir ."/version");
            }
            else {
              $version = 0;
            }


            $swagger = [
                "swagger" => "2.0",
                "info"=> [
                    "title"=> $this->name,
                    "description"=> "API",
                    "version"=> "$version"
                ],
                "host"=> $_SERVER['SERVER_NAME'],
                "basePath"=> dirname($_SERVER['SCRIPT_NAME']),
                "schemes"=> [
                    /*"http", */"https"
                ],
                "consumes"=> [
                    "application/json",
                    "multipart/form-data",
                    "application/x-www-form-urlencoded"
                ],
                "produces"=> [
                    "application/json"
                ],
                "tags"=> [
                ],
                'paths' => [],
                'definitions' => [],
                "securityDefinitions" => [
                    "basicAuth" => [
                        "description" => "Global Security",
                        "type" => "basic"
                    ]
                ]
            ];

            $additionalTypes = ['boolean', "string", "integer", "number"];

            foreach($additionalTypes as $adType) {
                $swagger['definitions'][ucfirst($adType)."Response"] = [
                    "type" => "object",
                    "properties" => [
                        "value" => ['type' => $adType]
                    ]
                ];
            }

            foreach($this->tables as $name => $table) {
                if(! empty($this->filter) && ! in_array($name, $this->filter)) {
                    continue;
                }

                $table->setNamespace($modelsNS);

                $swagger['tags'][] = ['name' => $table->camelCase()];

                $pathes = $table->getSpecificMethods($additionalTypes);

                $swagger['definitions'][$table->camelCase()] = $table->toSwaggerDefinition();

                if($upload_class === $table->camelCase()) {
                    $swagger['paths']["/". $table->camelCase()] = $table->toSwaggerFormPathes('list', 'post');
                    $pathes_with_id = $table->toSwaggerFormPathes('get', 'delete');

                    if(count($pathes_with_id)) {
                        $swagger['paths']["/". $table->camelCase() ."/{id}"] = $pathes_with_id;
                    }

                }
                else {
                    $swagger['paths']["/". $table->camelCase()] = $table->toSwaggerPathes('list', 'post');
                    $pathes_with_id = $table->toSwaggerPathes('get', 'put', 'delete');

                    if(count($pathes_with_id)) {
                        $swagger['paths']["/". $table->camelCase() ."/{id}"] = $pathes_with_id;
                    }

                    if($auth_class === $table->camelCase()) {
                        $pathes_for_me = $table->toSwaggerPathes(false, 'get', 'put', 'delete');

                        if(count($pathes_for_me)) {
                            $swagger['paths']["/me"] = $pathes_for_me;
                        }
                    }


                    if(!empty($pathes)) {
                        $swagger['paths'] += $pathes;
                    }
                }

                //$swagger['paths']

                $table->saveMeta();
            }

            //print_r($swagger);

            $json = json_encode($swagger, JSON_PRETTY_PRINT);

            // return '';

            //var_dump(json_last_error_msg());

            if(file_exists($specs_dir ."/specs_$version.json")) {
              $old = file_get_contents($specs_dir ."/specs_$version.json");
              if($old == $json) {
                return $json;
              }
              else {

                $diff = \Nx\Utils::deep_diff($swagger, json_decode($old, true));
                $changelog = \Nx\Utils::diffToText($diff);

                $changelog = "<h1>" . date('d/m/Y H:i:00') ." : Version ". ($version + 1) ."</h1>\n<ul>". $changelog ."</ul>";
                $changelog .= "<p><a href='?generate=old&version=". $version ."'>See old Swagger file</a></p>";

                if(file_exists($specs_dir ."/changelog.html")) {
                  $html = $changelog ."\n". file_get_contents($specs_dir ."/changelog.html");
                }
                else {
                  $html = $changelog;
                }

                file_put_contents($specs_dir ."/changelog.html", $html);

              }
            }

            $version++;
            $swagger['info']['version'] = "$version";



            $json = json_encode($swagger, JSON_PRETTY_PRINT);

            file_put_contents($specs_dir ."/specs_$version.json", $json);
            file_put_contents($specs_dir ."/version", $version);

            return $json;
        }



        public function toPHP($modelsNS = "") {
            if(! file_exists(__DIR__ .'/../../.traits')) {
                mkdir(__DIR__ .'/../../.traits', 0777, true);
            }

            if(! file_exists(__DIR__. "/../../models")) {
                mkdir(__DIR__. "/../../models", 0777, true);
            }

            foreach($this->tables as $table) {
                $table->setNamespace($modelsNS);

                $table->toTrait(true);
                $table->toClass(true, $modelsNS);
            }
        }



    }
}
?>
