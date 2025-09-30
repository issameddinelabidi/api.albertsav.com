<?php

namespace Nx\RestAPI {

    class API
    {

        protected $db;
        protected $params = [];
        protected $columnForDelete;



        public function __construct(array $params = array())
        {
            $params += ["modelsNS" => "", 'blacklist' => []];

            $this->db = \Nx\DI::get('db');

            if (!empty($params['columnForDelete'])) {
                $this->columnForDelete = $params['columnForDelete'];
            }

            $this->params = $params;


            ob_start();
        }


        protected function readInput()
        {

            if (!empty($_POST)) {
                foreach ($_POST as $pk => $pv) $_POST[$pk] = str_replace(['<script>', '</script>'], ['', ''], $pv);

                return $_POST;
            }

            $input = trim(file_get_contents('php://input'));
            if (strlen($input) && $input[0] == "{") {
                return $_REQUEST = json_decode($input, true);
            } else {
                parse_str($input, $tab);
                $_REQUEST = $tab;
                return $tab;
            }
        }



        protected function checkRights($method, $meta, $level = 0)
        {
            $method_level = empty($meta[$method]) ? 0 : $meta[$method]['level'];

            if ($method_level > $level) {
                throw new \Exception("Not allowed", 401);
            }

            return true;
        }



        public function handle()
        {

            try {
                $path_info = empty($_SERVER['PATH_INFO']) ? "" : trim($_SERVER['PATH_INFO'], " /");


                if (empty($path_info)) {
                    // refresh Traits and generate Swagger
                    $reflection = new DBReflection($this->db, $this->params['database'], $this->params['blacklist']);
                    $reflection->toPHP($this->params['modelsNS']);

                    if (isset($_GET['tables'])) {
                        if (is_array($_GET['tables'])) {
                            $reflection->filter = $_GET['tables'];
                        } else {
                            $reflection->filter = explode(',', $_GET['tables']);
                        }
                    }

                    if (isset($_GET['generate'])) {
                        switch ($_GET['generate']) {
                            case "sqlite":
                                header("Content-Type: text/plain");
                                echo $reflection->toSqlite();
                                break;

                            case "old":
                                header("Content-Type: application/json");
                                if (file_exists(__DIR__ . '/../../.specs/specs_' . (int) $_GET['version'] . ".json")) {
                                    echo file_get_contents(__DIR__ . '/../../.specs/specs_' . (int) $_GET['version'] . ".json");
                                }
                                break;

                            case "changelog":
                                header("Content-Type: text/html");
                                echo "<html><head><title>Changelog</title></head><body>";

                                if (file_exists(__DIR__ . '/../../.specs/changelog.html')) {
                                    echo file_get_contents(__DIR__ . '/../../.specs/changelog.html');
                                } else {
                                    echo "Nothing yet";
                                }

                                echo "</body></html>";
                                break;
                        }
                    } else {
                        header("Content-Type: application/json");

                        echo $reflection->toSwagger($this->params['modelsNS'], isset($this->params['auth']) ? $this->params['auth']['class'] : null, isset($this->params['upload']) ? $this->params['upload']['class'] : null);
                    }
                } else {
                    $__IS_ME__ = false;

                    if (isset($this->params['auth'])) {
                        $this->params['auth']['check']();

                        if ($path_info == "me") {
                            $path_info = $this->params['auth']['class'] . "/" . $this->params['auth']['getId']();
                            $__IS_ME__ = true;
                        }
                    }

                    $path_info = explode('/', $path_info);
                    $class_name = (empty($this->params['modelsNS']) ? "" : $this->params['modelsNS'] . "\\") . ucfirst(array_shift($path_info));

                    if (!class_exists($class_name)) {
                        throw new \Exception("No such object $class_name", 404);
                    }

                    $meta = $class_name::_nx_loadMeta();

                    $level = 0;
                    if (!empty($this->params['checkRightsLevel']) && is_callable($this->params['checkRightsLevel'])) {
                        $level = (int) $this->params['checkRightsLevel']();
                    }



                    //  print_r($_SERVER);
                    if (!empty($this->params['aclFilter']) && is_callable($this->params['aclFilter'])) {
                        $acl_condition = (array) $this->params['aclFilter']($class_name);
                    } else {
                        $acl_condition = [];
                    }

                    $class_name::$right_level = $level;


                    $_method = null;

                    if (!empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']) && $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] == "PATCH") {
                        $_SERVER['REQUEST_METHOD'] = "PATCH";
                    }

                    switch ($_SERVER['REQUEST_METHOD']) {

                        case "GET":
                            if (empty($path_info)) {
                                // Methode list
                                $_method = "list";

                                $this->checkRights('_nx_sqlForList', $meta, $level);

                                $get = $_GET + ['filter' => []];

                                if (is_string($get['filter'])) {
                                    $f = json_decode($get['filter']);
                                    $get['filter'] = is_array($f) ? $f : [];
                                }

                                if (!empty($this->params['genericFilter']) && is_callable($this->params['genericFilter'])) {
                                    $get['filter'] = array_merge($get['filter'], (array) $this->params['genericFilter']());
                                }

                                foreach ($acl_condition as $k => $v) {
                                    $get['filter'][] = $k . ",eq," . $v;
                                }

                                $result = $class_name::_nx_getList($get, $this->db);
                            } else {
                                $_method = "detail";

                                /*  if(isset($this->params['auth']) && $this->params['auth']['class'] == $class_name && strtolower($path_info[0]) == "_me") {
                                $path_info[0] = $this->params['auth']['getId']();
                                }
                                else {*/

                                if (!$__IS_ME__) {
                                    $this->checkRights('_nx_sqlForGet', $meta, $level);
                                }

                                //  }

                                $result = $class_name::_nx_getOne($path_info[0], $_GET, $this->db, $acl_condition);

                                if (!$result) :
                                    throw new \Exception("Unknown object with id " . $path_info[0], 650);
                                endif;
                            }
                            break;



                        case "POST":
                            $_method = "create";
                            $this->checkRights('_nx_sqlForCreate', $meta, $level);

                            $_is_file_upload = false;
                            if (isset($this->params['upload']) && $this->params['upload']['class'] == $class_name && isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name']) /*&& isset($this->params['upload']['handler']) && $this->params['upload']['handler'] instanceof \Nx\FileUploader*/) {
                                $params = array_filter($_POST, 'strlen') + (array) $this->params['upload']['handler']->handle($_FILES['file'], isset($_POST['type']) ? $_POST['type'] : "");
                                $_is_file_upload = true;
                            } else {
                                $params = $this->readInput();
                            }

                            if (!empty($this->params['writeFilter']) && is_callable($this->params['writeFilter'])) {
                                $params = (array) $this->params['writeFilter']($params, "create");
                            }

                            $params = $acl_condition + $params;


                            $result = $class_name::_nx_create($params, $this->db);

                            if ($_is_file_upload) {
                                $result = $class_name::_nx_getOne($result, [], $this->db);
                            }
                            break;



                        case "PUT":
                            $_method = "update";
                            /*if(isset($this->params['auth']) && $this->params['auth']['class'] == $class_name && strtolower($path_info[0]) == "_me") {
                            $path_info[0] = $this->params['auth']['getId']();
                            }
                            else {
                            $this->checkRights('_nx_sqlForUpdate', $meta, $level);
                            }*/
                            if (!$__IS_ME__) {
                                $this->checkRights('_nx_sqlForUpdate', $meta, $level);
                            }

                            if (empty($path_info[0])) {
                                throw new \Exception("Missing id for UPDATE", 900);
                            }

                            $params = $this->readInput();

                            if (!empty($this->params['writeFilter']) && is_callable($this->params['writeFilter'])) {
                                $params = (array) $this->params['writeFilter']($params, "update");
                            }

                            $params = $acl_condition + $params;

                            $result = $class_name::_nx_update($path_info[0], $params, $this->db, $acl_condition);
                            break;



                        case "DELETE":
                            $_method = "delete";
                            /*  if(isset($this->params['auth']) && $this->params['auth']['class'] == $class_name && strtolower($path_info[0]) == "_me") {
                            $path_info[0] = $this->params['auth']['getId']();
                            }
                            else {
                            $this->checkRights('_nx_sqlForDelete', $meta, $level);
                            }*/

                            if (!$__IS_ME__) {
                                $this->checkRights('_nx_sqlForDelete', $meta, $level);
                            }

                            if (empty($path_info[0])) {
                                throw new \Exception("Missing id for DELETE", 901);
                            }

                            if (empty($this->columnForDelete)) {
                                $result = $class_name::_nx_delete($path_info[0], $this->db, $acl_condition);
                            } else {
                                $result = $class_name::_nx_update($path_info[0], [$this->columnForDelete => true], $this->db, $acl_condition);
                            }

                            break;



                        case "PATCH":
                            if (empty($path_info[1])) {
                                throw new \Exception("Missing method for PATCH", 655);
                            }
                            $object = $class_name::_nx_getOne($path_info[0], $_GET, $this->db, $acl_condition);

                            if (!$object) {
                                throw new \Exception("Unknown object with id " . $path_info[0], 650);
                            }

                            if (is_callable([$object, $path_info[1]])) {
                                $input_params = $this->readInput();

                                $this->checkRights($path_info[1], $meta, $level);


                                $params = [];
                                foreach ($meta[$path_info[1]]['params'] as $p) {
                                    if (isset($input_params[$p])) {
                                        $params[] = $input_params[$p];
                                    } else {
                                        throw new \Exception("Missing param $p", 703);
                                    }
                                }

                                $result = call_user_func_array([$object, $path_info[1]], $params);
                            } else {
                                throw new \Exception("Method Not Allowed", 405);
                            }
                            break;


                        default:
                            throw new \Exception("Method Not Allowed", 405);
                    }

                    header("Access-Control-Allow-Origin: *");
                    header("Content-Type: application/json");
                    header("Nx-Timestamp: " . time());

                    if ($class_name::$total_rows) {
                        header("Nx-Total-Rows: " . $class_name::$total_rows);
                    }

                    switch (gettype($result)) {
                        case "integer":
                        case "boolean":
                        case "double":
                        case "float":
                        case "string":
                            $result = ["value" => $result];
                            break;

                        case "object":
                        case "array":
                            break;

                        default:
                            throw new \Exception("Bad response type " . gettype($result), 1234);
                    }



                    $res = json_encode($result, JSON_PRETTY_PRINT);

                    $errors = ob_get_clean();

                    if (defined('DEBUG')) {


                        $st = "\n\n------------------------\n" . date('Y-m-d H:i:s') . " - " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI'] . " - " .   @$_SERVER['HTTP_ACCEPT_LANGUAGE'] . "\n";
                        $st .= print_r($_REQUEST, true);

                        if ($_method == "list") {
                            $st .= "\n$errors" . count($result) . " object(s) sent";
                        } else {
                            $st .= "\n$res";
                        }

                        file_put_contents(DEBUG, $st, FILE_APPEND);
                    }

                    echo $res;
                }
            } catch (\Exception $e) {
                header("Access-Control-Allow-Origin: *");
                header("Nx-Error-Code: " . (int) $e->getCode() ?: 1000, true, 400);
                header("Nx-Error: " . (str_replace("\n", "\t", $e->getMessage()) ?: "Unknown Error"));
                header("Nx-Timestamp: " . time());

                $errors = ob_get_clean();

                if (!empty($_SERVER['HTTP_NX_DEBUG'])) {
                    echo $e->getMessage(), "\n";
                    echo $e->getTraceAsString();
                }



                if (defined('DEBUG')) {

                    $st = "\n\n------------------------\n" . date('Y-m-d H:i:s') . " - " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI'] . " - " .   @$_SERVER['HTTP_ACCEPT_LANGUAGE'] . "\n";
                    $st .= print_r($_REQUEST, true);
                    $st .= $errors;
                    $st .= $e->getMessage() . "\n";
                    $st .= $e->getTraceAsString();

                    file_put_contents(DEBUG, $st, FILE_APPEND);
                }



                die("{}");
            }
        }
    }
}
