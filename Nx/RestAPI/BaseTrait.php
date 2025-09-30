<?php

    namespace Nx\RestAPI {

        trait BaseTrait {

            protected $_nx_vars = array();
            public $_extra = [];
            static public $total_rows;



            static private $_nx_filtersOp = [
                "eq" => "= ?",
                "neq" => "!= ?",
                "gt" => "> ?",
                "ge" => ">= ?",
                "lt" => "< ?",
                "le" => "<= ?",
                "like" => "LIKE ?",
                "null" => "IS NULL",
                "nnull" => "IS NOT NULL",
                "btw" => "between ? AND ?",
                "in" => "IN (%s)",
                "around" => "around"
            ];



            static public $right_level = 0;



            static public function _nx_loadMeta() {
                return json_decode(file_get_contents(__DIR__. "/../../.traits/". __CLASS__ .".def"), true);
            }



            public function __get($var) {
                return isset($this->_nx_vars[$var]) ? $this->_nx_vars[$var] : null;
            }



            public function __set($var, $val) {
                if(isset(static::$_nx_filter[$var])) {
                    return $this->_nx_vars[$var] = is_null($val) ? null : filter_var($val, static::$_nx_filter[$var]['filter'], static::$_nx_filter[$var]);
                }
                else {
                  $this->_extra[$var] = $val;
                }

                return $val;
            }

            public function multiSet(Array $list) {
              $vars = filter_var_array($list, static::$_nx_filter, false);
              $this->_nx_vars = $vars + $this->_nx_vars;
            }


            public function __isset($var) {
                return isset($this->_nx_vars[$var]);
            }



            public function __unset($var) {
                unset($this->_nx_vars[$var]);
            }


            #[\ReturnTypeWillChange]
            public function jsonSerialize() {
                return $this->_nx_hide($this->_nx_vars);
            }



            public function save(\PDO $db) {
                if(isset($this->_nx_vars[static::$_nx_key])) {
                    static::_nx_update($this->_nx_vars[static::$_nx_key], $this->_nx_vars, $db);
                }
                else {
                    $this->_nx_vars[static::$_nx_key] = static::_nx_create($this->_nx_vars, $db);
                }
            }



            static private function _nx_transformFilter($filter, \PDO $db,  array & $additionalFields = []) {
                $f = explode(',', $filter);

                if(isset(static::$_nx_filtersOp[$f[1]])) {
                    $f[1] = static::$_nx_filtersOp[$f[1]];

                    if($f[1] == 'around') {
                        // Compute bounding box around the point

                        list($pLat, $pLng) = explode(';', $f[0]);

                        if(! isset(static::$_nx_filter[$pLat]) || ! isset(static::$_nx_filter[$pLng])) {
                            return ["-"];
                        }

                        list($lat, $lng) = explode(';', $f[2]);

                        $lat = (float) $lat;
                        $lng = (float) $lng;

                        $angular = array_pop($f) * 1000 / 6371000;

                        $radLat = deg2rad($lat);
                        $radLng = deg2rad($lng);

                        $minLat = $radLat - $angular;
                        $maxLat = $radLat + $angular;
                        $minLon = 0;
                        $maxLon = 0;


                        $MIN_LAT = deg2rad(-90);   // -PI/2
                        $MAX_LAT = deg2rad(90);    //  PI/2
                        $MIN_LON = deg2rad(-180);  // -PI
                        $MAX_LON = deg2rad(180);

                        if ($minLat > $MIN_LAT && $maxLat < $MAX_LAT) {
                            $deltaLon = asin(sin($angular) / cos($radLat));
                            $minLon = $radLng - $deltaLon;

                            if ($minLon < $MIN_LON) $minLon += 2 * pi();
                            $maxLon = $radLng + $deltaLon;
                            if ($maxLon > $MAX_LON) $maxLon -= 2 * pi();
                        }
                        else {
                            // a pole is within the distance
                            $minLat = max($minLat, $MIN_LAT);
                            $maxLat = min($maxLat, $MAX_LAT);
                            $minLon = $MIN_LON;
                            $maxLon = $MAX_LON;
                        }

                        $additionalFields[] = "( 6371 * acos( cos( radians($lat) ) * cos( radians( $pLat ) )
                        * cos( radians($pLng) - radians($lng)) + sin(radians($lat))
                        * sin( radians($pLat)))) AS _distance";

                        return [ $pLat, " >= ? AND $pLat <= ? AND $pLng >= ? AND $pLng <= ?", rad2deg($minLat), rad2deg($maxLat), rad2deg($minLon), rad2deg($maxLon) ];

                    }
                    else {
                        if(strpos($f[1], "%s") !== false) {
                            if(count($f) == 2) {
                                return ["-"];
                            }
                            else {
                                $ff[0] = array_shift($f);
                                $str = array_shift($f);
                                foreach($f as &$param) {
                                    $param = $db->quote($param);
                                }

                                $ff[1] = sprintf($str, implode(',', $f));

                                $f = $ff;
                            }
                        }
                    }

                }
                else {
                    return ["-"];
                }

                return $f;
            }



            static private function _nx_filterParams(Array $params = array(), \PDO $db) {
                $result = ['filter' => []];

                $additionalFields = [];

                if(isset($params['filter'])) {
                    foreach($params['filter'] as $filter) {
                        $f = static::_nx_transformFilter($filter, $db, $additionalFields);

                        if(! isset(static::$_nx_filter[$f[0]])) {
                            continue;
                        }
                        /*  elseif(static::$_nx_filter[$f[0]]['filter'] == FILTER_UNSAFE_RAW && $f[1] == "= ?") {
                        $f[1] = "LIKE ?";
                        }*/

                        $result['filter'][] = $f;
                    }
                }

                if(isset($params['fields'])) {
                    $result['fields'] =  array_keys(array_intersect_key(array_flip(explode(',', $params['fields'])), static::$_nx_filter));
                }
                else {
                    $result['fields'] = array_keys(static::$_nx_filter);
                }

                if(! empty($additionalFields)) {
                    $result['fields'] = array_merge($result['fields'], array_map("\\Nx\\SQL::expr", $additionalFields));
                }

                if(isset($params['limit'])) {
                    $limits = explode(',', "0,". $params['limit']);
                    $l2 = (int) array_pop($limits);
                    $l1 = (int) array_pop($limits);

                    $result['limit'] = "$l1,$l2";
                }

                if(isset($params['calc_rows'])) {
                    $result['calc_rows'] = true;
                }

                if(!empty($params['order'])) {
                    $o1 = explode(',', $params['order']);
                    $order = [];

                    foreach($o1 as $f) {
                        $f2 = explode(" ", trim($f));
                        $order[$f2[0]] = $f;
                    }

                    $result['order'] = implode(', ', array_intersect_key($order, static::$_nx_filter));
                }

                return $result;
            }



            static public function _nx_getList(Array $input_params = array(), \PDO $db) {

                $params = static::_nx_filterParams($input_params, $db);

                $calc_rows = ! empty($params['calc_rows']);

                $additional = array_diff_key($input_params, $params);

                $query = static::_nx_sqlForList($params, $additional);
                if($query instanceof \Nx\SQL) {
                    $query = $query->getSqlAndParams($params);
                }

                $stmt = $db->prepare($query);


                try {
                    $stmt->execute((array) $params);

                    if($calc_rows) {
                        $nb_rows = $db->query("SELECT FOUND_ROWS()")->fetchColumn(0);

                        static::$total_rows = $nb_rows;
                    }
                    


                } catch(\Exception $e) {
                    static::toErrorMessage($e, "list");
                }


                return $stmt->fetchAll(\PDO::FETCH_CLASS, get_called_class());
            }



            static protected function toErrorMessage(\Exception $e, $method) {

                throw $e;

            }



            static public function _nx_delete($id, \PDO $db, Array $acl_condition = array()) {
                $db->beginTransaction();

                $query = static::_nx_sqlForDelete($id, $acl_condition);

                $params = [$id];

                if($query instanceof \Nx\SQL) {
                    $query = $query->getSqlAndParams($params);
                }

                $stmt = $db->prepare($query);
                try {
                    $stmt->execute($params);

                } catch(\Exception $e) {
                    static::toErrorMessage($e, "delete");
                }

                $num = $stmt->rowCount();
                $db->commit();

                return $num;
            }



            static public function _nx_update($id, Array $params, \PDO $db, Array $acl_condition = array()) {
                $db->beginTransaction();

                $params = filter_var_array($params, static::$_nx_filter, false);

                if(empty($params)) {
                    return 0;
                }

                $query = static::_nx_sqlForUpdate($id, $params, $acl_condition);
                if($query instanceof \Nx\SQL) {
                    $query = $query->getSqlAndParams($params);
                }

                $stmt = $db->prepare($query);
                // $stmt->execute($params);
                try {
                    $stmt->execute($params);

                } catch(\Exception $e) {
                    static::toErrorMessage($e, "update");
                }

                $num = $stmt->rowCount();
                $db->commit();

                if(method_exists(get_called_class(), '_nx_postUpdate')) {
                    static::_nx_postUpdate(static::_nx_getOne($id, [], $db));
                }

                return $num;
            }



            static public function _nx_create(Array $input_params, \PDO $db) {
                $db->beginTransaction();

                $params = filter_var_array($input_params, static::$_nx_filter, false);

				        if(static::$_nx_clear_key_on_post) {
                  unset($params[static::$_nx_key]);
                }


                $key_value = isset($params[static::$_nx_key]) ? $params[static::$_nx_key] : null;

                $query = static::_nx_sqlForCreate($params);

                $object_before = $params;

                if($query instanceof \Nx\SQL) {
                    $query = $query->getSqlAndParams($params);
                }

                $stmt = $db->prepare($query);

                try {
                    $stmt->execute($params);

                } catch(\Exception $e) {
                    static::toErrorMessage($e, "create");
                }

                $last_id = (int) $db->lastInsertId();

                $db->commit();

                if($last_id == 0) {
                    if(isset($object_before[static::$_nx_key])) {
                      $last_id = $object_before[static::$_nx_key];
                    }
                    else {
                      $last_id = $key_value;
                    }

                }

                if(method_exists(get_called_class(), '_nx_postCreate') && $last_id != 0) {
                    static::_nx_postCreate(static::_nx_getOne($last_id, [], $db));
                }

                return $last_id;
            }



            static public function _nx_getOne($id, Array $params, \PDO $db, Array $acl_condition = array()) {
                $params = static::_nx_filterParams($params, $db);
                $query = static::_nx_sqlForGet($id, $params, $acl_condition);

                if($query instanceof \Nx\SQL) {
                    $query = $query->getSqlAndParams($params);
                }
                else {
                    $params = [$id];
                }

                $stmt = $db->prepare($query);
                $stmt->execute($params);

                /*  $query = static::_nx_sqlForGet($id, $params, $acl_condition);
                $stmt = $db->prepare();
                $stmt->execute((array) $id);*/

                $stmt->setFetchMode(\PDO::FETCH_CLASS, get_called_class());
                $obj = $stmt->fetch();

                $stmt->closeCursor();

                return $obj;
            }



            static private function _nx_prepareFiltersForList(Array $params, Array &$bind = array(), $prefix = "") {
                $filters = [];

                if(!empty($prefix)) {
                    $prefix .= ".";
                }

                if(empty($params['filter'])) {
                    return;
                }

                foreach($params['filter'] as $filter) {
                    $filters[] = $prefix . array_shift($filter) ." ". array_shift($filter);
                    $bind = array_merge($bind, $filter);
                }

                return $filters;
            }



        }
    }
?>
