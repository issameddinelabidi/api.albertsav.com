<?php
    namespace Nx\RestAPI {
        class DBTable {

            protected $fields = [];
            protected $key;
            protected $name;
            protected $blacklist;
            protected $modelsNS = "";
            protected $meta = [];
            protected $createStatement = "";
            protected $required = [];
            protected $docComment = "";



            public function setNamespace($modelsNS) {
                $this->modelsNS = $modelsNS;
            }



            public function toSqlite() {
                return $this->createStatement;
            }



            public function __construct(\PDO $db, $database, $table, Array $blacklist = []) {
                $this->name = $table;
                $this->blacklist = $blacklist;

                $stmt = $db->prepare("SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_COMMENT, COLUMN_TYPE, EXTRA
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_NAME = :table AND TABLE_SCHEMA = :db ORDER BY ordinal_position");
                $stmt->execute(['table' => $table, 'db' => $database]);
                $stmt->setFetchMode(\PDO::FETCH_ASSOC);

                $fields = [];
                $levels = [];
                $pk     = [];
                $rows   = [];
                $required = [];

                foreach($stmt as $row) {
                    $l = intval($row['column_comment']);
                    $levels += [ $l => []];
                    $levels[$l][] = $row['column_name'];

                    $rows[] = '    "'. $row['column_name'] .'" '. str_replace("unsigned", "", $row['column_type']);

                    if($row['is_nullable'] !== "YES") {
                      $required[] = $row['column_name'];
                    }

                    switch($row['data_type']) {
                        case "json":
                        case "varchar":
                        case "text":
                        case "char":
                        case "longtext":
                        case "mediumtext":
                        case "enum":

                            $fields[$row['column_name']] = "string";
                        break;

                        case "tinyint":
                            $fields[$row['column_name']] = "boolean";
                        break;

                        case "smallint":
                        case "bigint":
                        case "mediumint":
                        case "int":
                            $fields[$row['column_name']] = "integer";
                        break;

                        case "date":
                            $fields[$row['column_name']] = "date-time";
                        break;

                        case "double":
                        case "decimal":
                            $fields[$row['column_name']] = "double";
                        break;

                        case "float":
                            $fields[$row['column_name']] = "float";
                        break;

                        case "timestamp":
                        case "datetime":
                            $fields[$row['column_name']] = "date-time";
                        break;

                        default:

                        die($row['data_type']);
                    }

                    if($row['column_key'] == 'PRI') {
                        $this->key = $row['column_name'];
                        $pk[] = '"'. $row['column_name'] .'"';
                    }
                }

                $this->fields = $fields;
                $this->required = $required;

                if(empty($this->key)) {
                    if(isset($this->fields['id'])) {
                        $this->key = "id";
                        $pk[] = '"id"';

                        $this->blacklist = array_merge($this->blacklist, ["update", "create", "delete"]);
                    }
                    else {
                        $this->blacklist = array_merge($this->blacklist, ["get", "update", "create", "delete"]);
                    }
                }

                if(count($pk)) {
                    $rows[] = "PRIMARY KEY (". implode(', ', $pk) .")";
                }

                $this->createStatement = "CREATE TABLE \"$table\" (\n". implode(",\n", $rows) .");\n";
                //  $this->meta['__FIELDS__'] = $levels;
            }



            public function camelCase() {
                $t = explode('_', strtolower($this->name));
                $st = "";

                foreach($t as $part) {
                    $st .= ucfirst(rtrim($part, "s"));
                }

                return $st;
            }



            protected function createFilter() {
                $filter = array();

                foreach($this->fields as $name => $type) {
                    switch($type) {
                        case "string":
                        case "date":
                        case "date-time":
                            $filter[$name] = array('filter' => FILTER_UNSAFE_RAW, 'flags' => FILTER_FLAG_NO_ENCODE_QUOTES);
                        break;

                        case "boolean":
                            $filter[$name] = array('filter' => FILTER_VALIDATE_BOOLEAN);
                        break;

                        case "integer":
                            $filter[$name] = array('filter' =>FILTER_VALIDATE_INT);
                        break;

                        case "double":
                        case "float":
                            $filter[$name] = array('filter' =>FILTER_VALIDATE_FLOAT);
                        break;

                        default:

                        die("filter ". $type);
                    }
                }

                return $filter;
            }



            public function toTrait($create_file = false) {
                $full_php = file_get_contents(__DIR__. "/trait_tpl.php");
                $full_php = str_replace("{{table}}", $this->name, $full_php);
                $full_php = str_replace("{{filter}}", var_export($this->createFilter(), true), $full_php);
                $full_php = str_replace("{{className}}", $this->camelCase(), $full_php);
                $full_php = str_replace("{{ID}}", $this->key, $full_php);
                $full_php = str_replace("{{required}}", var_export(array_fill_keys($this->required, 1), true), $full_php);

                if(! empty($this->key) && $this->fields[$this->key] == "integer") {
                    $full_php = str_replace("{{clear_key_on_post}}", 'true', $full_php);
                }
                else {
                  $full_php = str_replace("{{clear_key_on_post}}", 'false', $full_php);
                }



                // Update Trait Code to remove methods
                if(! empty($this->blacklist)) {
                    $tokens = token_get_all($full_php);
                    $source = "";
                    $clear = false;
                    $cnt = 0;

                    foreach($tokens as $token) {
                        if($clear) {
                            if(is_string($token) && trim($token) == "{") {
                                if($cnt++ == 0) {
                                    // first {
                                    $source .= " {  throw new \Exception('Method Not Allowed', 405); ";
                                    continue;
                                }
                            }

                            if(is_string($token) && trim($token) == "}") {
                                if(--$cnt == 0) {
                                    // last }
                                    $source .= " } ";
                                    $clear = false;
                                    continue;
                                }
                            }

                            if($cnt) {
                                continue;
                            }
                            else {
                                $source .= is_array($token) ? $token[1] : $token;
                            }

                        }
                        else {
                            if(is_array($token)) {
                                if(strpos($token[1], '_nx_sqlFor') === 0) {
                                    $action = strtolower(str_replace('_nx_sqlFor', "", $token[1]));
                                    if(in_array($action, $this->blacklist)) {
                                        $clear = true;
                                        $cnt = 0;
                                    }

                                }
                            $source .= $token[1];
                            }
                            else {
                                $source .= $token;
                            }
                        }

                    }
                    $full_php = $source;
                }

                if($create_file) {
                    file_put_contents(__DIR__. "/../../.traits/".$this->camelCase() .".php", $full_php);
                }

                return $full_php;
            }



            public function toClass($create_file = false) {
                $methods = array(
                    "_nx_sqlForList" => '(Array & $params = array())',
                    "_nx_sqlForDelete" => '(& $id, Array $acl_condition = array())',
                    "_nx_sqlForUpdate" => '($id, Array  & $params, Array $acl_condition = array() )',
                    "_nx_sqlForCreate" => '(Array  & $params)',
                    "_nx_sqlForGet" => '(& $id, Array $params = array(), Array $acl_condition = array())'
                );

                $aliases = "";
                $code = "";

                foreach($methods as $name => $params) {
                    preg_match_all('/\\$\\w+/', $params, $params_vars);

                    $aliases .= "\n$name as _$name;";

                    $code .= "\n/**\n* @access_level: 0\n**/\nprotected static function $name $params {
                    return self::_$name(". implode(", ", $params_vars[0]) .");
                    }\n";
                }

                $full_php = '<?php '.

                (! empty($this->modelsNS) ? "namespace ". $this->modelsNS .";" : "")

                .'
                class '. $this->camelCase() .' implements \\JsonSerializable {
                use \\Nx\RestAPI\\Traits\\'. $this->camelCase() ." { $aliases  } \n $code \n//protected function _nx_hide(Array \$vars) { return \$vars; }\n  }  ?>";

                $file_name = __DIR__. "/../../models/".$this->camelCase() .".php";

                if($create_file && ! file_exists($file_name)) {
                    file_put_contents($file_name, $full_php);
                }

                return $full_php;
            }



            public function toSwaggerFormPathes() {
                $pathes = func_get_args();
                $list = [];

                foreach($pathes as $p) {
                    $def = $this->toSwagger($p, "form");
                    if(!empty($def)) {
                        $list[$p == "list" ? "get" : $p] = $def;
                    }
                }

                return $list;
            }



            public function toSwaggerPathes() {
                $pathes = func_get_args();
                $__IS_ME__ = false;

                if($pathes[0] === false) {
                    $__IS_ME__ = true;
                    array_shift($pathes);
                }

                $list = [];

                foreach($pathes as $p) {
                    $def = $this->toSwagger($p, "body", $__IS_ME__);

                    if(!empty($def)) {
                        $list[$p == "list" ? "get" : $p] = $def;
                    }
                }

                return $list;
            }



            private function toSwagger($p, $where = "body", $__IS_ME__ = false) {
                $mapping = [
                    "get" => "get",
                    "put" => "update",
                    "post" => "create",
                    "delete" => "delete",
                    "list" => "list",
                    "patch" => "patch"
                ];

                if(in_array($mapping[$p], $this->blacklist)) {
                    return null;
                }

                $def = [];


                switch($p) {
                    case "get":
                        $def["summary"] = $__IS_ME__ ? "Read current logged user infos" : "Read one element";
                        if(! $__IS_ME__) {
                            /*  if(!isset($this->fields[$this->key])) {
                            return null;
                            }*/

                            $def["parameters"] = [
                                [
                                    "name"=> "id",
                                    "in"=> "path",
                                    "description"=> "Identifier for item.",
                                    "required"=> true,
                                    "type" => $this->fields[$this->key]
                                ]
                            ];
                        }

                        $def["responses"] = [
                            "200" => [
                                "description" => "Requested item.",
                                "schema"=> [
                                    '$ref'=> "#/definitions/". $this->camelCase()
                                ]
                            ]
                        ];
                    break;



                    case "list":
                        $def["summary"] = "Read many elements";
                        $def["parameters"] = [
                            [
                                "name"=> "fields",
                                "in"=> "query",
                                "description"=> "The fields of the object you want to get",
                                "required"=> false,
                                "type" => "string"
                            ],
                            [
                                "name"=> "limit",
                                "in"=> "query",
                                "description"=> "The limit and offset to apply to query results. (ex: 2000, 1000 gives items from 2000 to 3000)",
                                "required"=> false,
                                "type"=> "string"
                            ],

                            [
                                "name"=> "order",
                                "in"=> "query",
                                "description"=> "The order clause to apply to the query",
                                "required"=> false,
                                "type"=> "string"
                            ],

                            [
                                "name"=> "filter",
                                "in"=> "query",
                                "description"=> "Filters to be applied. AND condition",
                                "required"=> false,
                                "type" => "array",
                                "collectionFormat" => "multi",
                                "items" => [
                                    "type" => "string"
                                ]
                            ]
                        ];

                        $def["responses"] = [
                            "200" => [
                                "description" => "Array of items",
                                "schema"=> [
                                    'type'=> "array",
                                    "items"=> [
                                        '$ref'=> "#/definitions/". $this->camelCase()
                                    ]
                                ]
                            ]
                        ];
                    break;



                    case "put":
                    /*  if(!isset($this->fields[$this->key])) {
                    return null;
                    }*/
                    $def["summary"] = $__IS_ME__ ? "Update current logged user infos" : "Update one item";

                    if(! $__IS_ME__) {
                        $def["parameters"] = [
                            [
                                "name"=> "id",
                                "in"=> "path",
                                "description"=> "Identifier for item.",
                                "required"=> true,
                                "type" => $this->fields[$this->key]
                            ]
                        ];
                    }
                    else {
                        $def["parameters"] = [];
                    }

                    $def["parameters"][] = [
                        "name"=> "item",
                        "in"=> "body",
                        "description"=> "Properties of item to update.",
                        "required"=> true,
                        "schema"=> [
                            '$ref'=> "#/definitions/". $this->camelCase()
                        ]
                    ];

                    $def["responses"] = [
                        "200" => [
                            "description" => "Number of affected rows.",
                            "schema"=> [
                                '$ref' => "#/definitions/IntegerResponse"
                            ]
                        ]
                    ];
                    break;



                    case "post":
                        /*  if(!isset($this->fields[$this->key])) {
                        return null;
                        }*/

                        $def["summary"] = "Create";

                        if($where == "form") {
                            $def['consumes'] = [  "multipart\/form-data" ];
                            $def["parameters"]= [ [
                                "name"=> "file",
                                "in"=> "formData",
                                "description"=> "File to upload",
                                "required"=> true,
                                "type"=> "file"
                            ],
                            [
                                "name"=> "type",
                                "in"=> "formData",
                                "description"=> "Type of file",
                                "required"=> true,
                                "type"=> "string"
                            ]
                            ];

                            $def["responses"] = [
                                "200" => [
                                    "description" => "Full file infos.",
                                    "schema"=> [
                                        '$ref'=> "#/definitions/". $this->camelCase()
                                    ]
                                ]
                            ];
                        }
                        else {
                            $def["parameters"] = [
                                [
                                    "name"=> "item",
                                    "in"=> "body",
                                    "description"=> "Item to create.",
                                    "required"=> true,
                                    "schema"=> [
                                        '$ref'=> "#/definitions/". $this->camelCase()
                                    ]
                                ]
                            ];

                            $def["responses"] = [
                                "200" => [
                                    "description" => "Identifier of created item.",
                                    "schema"=> [
                                        '$ref' => "#/definitions/". ucfirst($this->fields[$this->key]) ."Response"
                                    ]
                                ]
                            ];
                        }
                    break;



                    case "delete":
                        /*  if(!isset($this->fields[$this->key])) {
                        return null;
                        }*/

                        $def["summary"] = $__IS_ME__ ? "Delete current logged user" :  "Delete one element";
                        if(! $__IS_ME__) {
                            $def["parameters"] = [
                                [
                                    "name"=> "id",
                                    "in"=> "path",
                                    "description"=> "Identifier for item.",
                                    "required"=> true,
                                    "type" => $this->fields[$this->key]
                                ]
                            ];
                        }

                        $def["responses"] = [
                            "200" => [
                                "description" => "Number of affected rows.",
                                "schema"=> [
                                    '$ref' => "#/definitions/IntegerResponse"
                                ]
                            ]
                        ];
                    break;
                }

                if(!empty($def)) {
                    $def["tags"] = [ $this->camelCase() ];

                    if(isset($mapping[$p])) {
                        $method_name = "_nx_sqlFor". ucfirst($mapping[$p]);

                        if(isset($this->meta[$method_name])) {
                            if(! empty($this->meta[$method_name]['level'])) {
                                $def['security'] = [[ "basicAuth" => [] ]];
                            }

                            if(! empty($this->meta[$method_name]['params'])) {

                                foreach($this->meta[$method_name]['params'] as $name => $type) {
                                    $def["parameters"][] = [
                                        "name"=> $name,
                                        "in"=> "query",
                                        "description"=> "",
                                        "required"=> false
                                    ] + $this->toSwaggerType($type);
                                }

                                //$def['security'] = [[ "basicAuth" => [] ]];
                            }
                        }
                    }

                    $list[$p == "list" ? "get" : $p] = $def;
                }

                return $def;
            }



            public function getSpecificMethods() {

                $pathes = [];

                $filename = __DIR__. "/../../models/".$this->camelCase() .".php";
                if(file_exists($filename)) {
                    include_once($filename);
                    $reflector = new \ReflectionClass((empty($this->modelsNS) ? "" : $this->modelsNS ."\\" ) .$this->camelCase());

                    $methods = $reflector->getMethods();

                    $docComment = trim(trim(str_replace("*", "", $reflector->getDocComment()), '/'));
                    if(preg_match("/([^@]+)/mi", $docComment, $matches)) {
                      $this->docComment = trim($matches[1]);
                    }



                    $preg = '/@access_level:?\s?(\d+)/';

                    $nx_methods = ['_nx_sqlForList', '_nx_sqlForDelete', '_nx_sqlForUpdate', '_nx_sqlForCreate', '_nx_sqlForGet'];

                    foreach($methods as $method) {
                        if(in_array($method->name, $nx_methods)) {
                            $comments = $method->getDocComment();
                            preg_match($preg, $comments, $results);

                            $this->meta[$method->name] = ['level' => count($results) ? (int) $results[1] : 0];

                            //Extra params
                            if(preg_match_all('/@param (\w+) \$(\w+)/', $comments,$vars)) {
                                $this->meta[$method->name]['params'] = [];
                                array_shift($vars);

                                for($i = 0; $i < count($vars[0]); ++$i) {
                                    $this->meta[$method->name]['params'][$vars[1][$i]] = $vars[0][$i];
                                }
                            }

                            continue;
                        }

                        if(! $method->isPublic()) {
                            continue;
                        }

                        $comments = $method->getDocComment();

                        if(! empty($comments)) {
                            if(preg_match($preg, $comments, $results)) {

                                $comments_lines = explode("\n", $comments);
                                $comment_desc = trim($comments_lines[1], "* ");

                                if(preg_match("/^@/", $comment_desc)) {
                                    $comment_desc = "Custom method";
                                }

                                $access_level = (int) $results[1];

                                $key = "/". $this->camelCase() ."/{id}/". $method->name;

                                $pathes[$key] = ['patch' =>
                                    [
                                        "consumes" =>  [ "application/x-www-form-urlencoded" ] ,
                                        "parameters" => [
                                        [
                                            "name"=> "id",
                                            "in"=> "path",
                                            "description"=> "Identifier for item.",
                                            "required"=> true,
                                            "type" => $this->fields[$this->key]
                                        ]],
                                        "summary" => $comment_desc
                                    ]
                                ];

                                //params
                                preg_match_all('/@param (\w+) \$(\w+)/', $comments,$vars);

                                $meta_params = [];
                                $parameters = $method->getParameters();

                                foreach($parameters as $p) {
                                    $meta_params[$p->name] = $p;
                                }

                                if(count($meta_params) != count($vars[0])) {
                                    die('Erreur de paramètres pour la méthode '. $this->camelCase() ."::". $method->name);
                                }

                                if(!empty($vars[0])) {
                                    foreach($vars[1] as $idx => $type) {
                                        if(! isset($meta_params[$vars[2][$idx]])) {
                                            die('Erreur de paramètres pour la méthode '. $this->camelCase() ."::". $method->name);
                                        }

                                        $pathes[$key]['patch']['parameters'][] = [
                                            "name"=> $vars[2][$idx],
                                            "in"=> "formData",
                                            "required"=> ! $meta_params[$vars[2][$idx]]->isOptional()
                                        ] + $this->toSwaggerType($type);
                                    }

                                    $pathes[$key]['patch']['parameters'] = array_values($pathes[$key]['patch']['parameters']);
                                }

                                // return
                                if(preg_match('/@return (\w+)/', $comments, $vars)) {
                                    $return_type = $this->toSwaggerType($vars[1]);

                                    switch($return_type['type']) {
                                        case "integer":
                                        case "number":
                                        case "boolean":
                                        case "string":
                                            $pathes[$key]['patch']['responses']["200"] = [
                                            "description" => "Generic response",
                                            "schema"=> ['$ref' => "#/definitions/". ucfirst($return_type['type'])."Response"]
                                            ];
                                            //$pathes[$key]['patch']['responses']["200"] = $return_type;
                                        break;

                                        default:
                                            $pathes[$key]['patch']['responses']["200"] = [
                                                "schema"=> ['$ref' => $return_type]
                                            ];
                                        break;
                                    }

                                }
                                $this->meta[$method->name] = ['level' => $access_level, 'params' => array_keys($meta_params)];
                            }
                        }

                    }
                }

                
                return $pathes;
            }



            protected function toSwaggerType($type) {
                switch($type) {
                    case "float":
                    case "double":
                        return [
                            'type' => "number",
                            'format' => $type
                        ];
                    break;

                    case "int":
                        $type = "integer";
                    break;

                    case "bool":
                        $type = "boolean";
                    break;

                    case "date-time":
                    case "date":
                        return [
                            'type' => "string",
                            'format' => $type
                        ];

                    break;

                }

                return [
                    'type' => $type
                ];
            }

            public function toSwaggerDefinition() {
                $list = [
                    'type' => 'object',
                    'properties' => []
                ];

                if(!empty($this->docComment)) {
                  $list['description'] = $this->docComment;
                }

                if(count($this->required)) {
                  $list['required'] = $this->required;
                }

                foreach($this->fields as $name => $type) {
                    $list['properties'][$name] = $this->toSwaggerType($type);

                    if($name == $this->key) {
                        $list['properties'][$name]["x-primary-key"] = true;
                    }
                }

                return $list;
            }



            public function saveMeta() {

                file_put_contents(__DIR__. "/../../.traits/". $this->camelCase() .".def", json_encode($this->meta));
            }



        }
    }
