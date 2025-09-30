<?php
    namespace Nx {

        class SQLExpr {
            private $expr;

            public function __construct($txt) {
                $this->expr = $txt;
            }

            public function __toString() {
                return $this->expr;
            }
        }

        abstract class SQL {

        protected $table;
        protected $where = [];
        protected $limit = [];
        protected $params = [];
        protected $emptyCondition = false;



        public static function query($table, $alias = null) {
            if($table instanceof SQL && is_null($alias)) {
                throw new \Exception("Missing alias for subquery");
            }

            return new SelectSQL($table, $alias);
        }



        public static function insert($table) {
            return new InsertSQL($table);
        }



        public static function update($table) {
            return new UpdateSQL($table);
        }



        public static function delete($table) {
            return new DeleteSQL($table);
        }



        public static function expr($v) {
            return new SQLExpr($v);
        }



        public function param($name, $value = null) {
            if(is_array($name)) {
                $this->params = array_merge($this->params, $name);
            }
            else {
                if(is_null($value)) {
                    $this->params[] = $name;
                }
                else {
                    $this->params[$name] = $value;
                }
            }

            return $this;
        }



        public function getParams() {
            return $this->params;
        }



        public function where() {
            $where = func_get_args();
            if(is_array($where[0])) {
                $where = $where[0];
            }

            $this->where = array_merge($this->where, $where);

            return $this;
        }



        public function limit($start, $length = 0) {
            if($length == 0) {
                if(strpos($start, ",")) {
                    $this->limit = explode(",", $start);
                }
                else {
                    $this->limit = [0, $start];
                }
            }
            else {
                $this->limit = [$start, $length];
            }

            return $this;
        }



        public function computeParams(& $sql) {
            $preg = "/(\?)|:(\w+)/mi";

            $list = [];
            $params = $this->params;

            $cnt = 0;
            $replace = function ($matches) use (& $list, $params, & $cnt) {

                if($matches[0] == "?") {
                    if(array_key_exists($cnt, $params)) {
                        $list[] = is_bool($params[$cnt]) ? (int) $params[$cnt] : $params[$cnt];
                        $cnt++;
                    }
                    else {
                        throw new \Exception("Missing parameter ". ($cnt + 1));
                    }
                }
                else {
                    if(array_key_exists($matches[2], $params)) {
                        $list[] = is_bool($params[$matches[2]]) ? (int) $params[$matches[2]] : $params[$matches[2]];
                    }
                    else {
                        throw new \Exception("Missing parameter ". $matches[2]);
                    }
                }

                return "?";
            };

            $sql = preg_replace_callback($preg, $replace, $sql);

            return $list;
        }



        public function getSqlAndParams(& $params) {
            $sql = $this->__toString();
            $params = $this->computeParams($sql);
            return $sql;
        }



        public function acceptEmptyCondition($accept) {
            $this->emptyCondition = (bool) $accept;
        }

        }


        class DeleteSQL extends SQL {
            protected function __construct($table) {
                $this->table = $table;
            }



            public function __toString() {
                $sql = "DELETE FROM `". $this->table ."`\n";

                if(!empty($this->where)) {
                    $sql .= " WHERE ". implode(' AND ', $this->where) ."\n";
                }
                else {
                    if(! $this->emptyCondition) {
                        throw new \Exception("You need a where clause");
                    }
                }

                if(!empty($this->limit)) {
                    $sql .= " LIMIT ". implode(', ', $this->limit);
                }

                return $sql;
            }
        }



        class UpdateSQL extends SQL {
            protected function __construct($table) {
                $this->table = $table;
            }



            public function __toString() {
                $sql = "UPDATE `". $this->table ."` SET \n";
                $fields = [];

                foreach($this->params as $name => $value) {
                    if(!is_numeric($name)) {
                        $fields[] = "`$name` = :$name";
                    }
                }

                if(empty($fields)) {
                    throw new \Exception("You need some fields to update");
                }

                $sql .= implode(", ", $fields);

                if(!empty($this->where)) {
                    $sql .= " WHERE ". implode(' AND ', $this->where) ."\n";
                }
                else {
                    if(! $this->emptyCondition) {
                        throw new \Exception("You need a where clause");
                    }
                }


                if(!empty($this->limit)) {
                    $sql .= " LIMIT ". implode(', ', $this->limit);
                }

                return $sql;
            }
        }



        class InsertSQL extends SQL {
            protected $orClause = "";
            protected $orUpdate = null;
            protected $insert = "INSERT";

            protected function __construct($table) {
                $this->table = $table;
            }

            public function replace() {
                $this->insert = "REPLACE";
                return $this;
            }

            public function ignore() {
                $this->orClause = " IGNORE ";
                return $this;
            }

            public function orUpdate($key = false) {
                $this->orClause = "";
                $this->orUpdate = $key;
                return $this;
            }


            public function __toString() {

                $sql = $this->insert ." ". $this->orClause ." INTO `". $this->table ."` (\n";

                $columns = [];
                $params = [];
                $update = [];

                foreach($this->params as $name => $value) {
                    if(is_numeric($name)) {
                        continue;
                    }

                    $columns[] = "`$name`";
                    $params[] = ":$name";
                    $update[] = "`$name` = VALUES(`$name`)";
                }

                if(empty($columns)) {
                    throw new \Exception("You need some fields to insert");
                }

                $sql .= implode(", ", $columns) .") VALUES (". implode(", ", $params)  .")";

                if(! is_null($this->orUpdate)) {
                    if($this->orUpdate) {
                      $update[] = "`". $this->orUpdate ."` = LAST_INSERT_ID(`". $this->orUpdate ."`) ";
                    }
                    $sql .= " ON DUPLICATE KEY UPDATE ". implode(", ", $update);
                }

                return $sql;
            }


        }


        class SelectSQL extends SQL {
            protected $alias;
            protected $fields       = [];
            protected $params       = [];
            protected $inner_join   = [];
            protected $left_join    = [];
            protected $group        = [];
            protected $order        = [];
            protected $having       = [];
            protected $distinct     = "";
            protected $calc_rows    = "";



            protected function __construct($table, $alias = null) {
                $this->table = $table;
                $this->alias = is_null($alias) ? " " : " AS `$alias` ";

                if ($table instanceof SelectSQL && $table->getCalcRows()){
                    $table->calcRows(false);
                    $this->calcRows();
                }
            }



            public function distinct() {
                $this->distinct = " DISTINCT ";
                return $this;
            }

            public function calcRows($add = true) {

                $this->calc_rows = $add ? " SQL_CALC_FOUND_ROWS " : '';
            }

            public function getCalcRows(){
                return $this->calc_rows!='';
            }

            public function fields() {
                $fields = func_get_args();

                if(is_array($fields[0])) {
                    $fields = $fields[0];
                }
                $this->fields = array_merge($this->fields, $fields);

                return $this;
            }



            public function clearFields() {
                $list = func_get_args();
                if(empty($list)) {
                    $this->fields = [];
                }
                else {
                    $this->fields = array_diff($this->fields, $list);
                }

                return $this;
            }


            public function having() {
                $this->having = array_merge($this->having, func_get_args());
                return $this;
            }



            public function innerJoin($table, $condition, $alias = null) {
                if($table instanceof SQL) {
                    $this->inner_join[$alias] = [$table, $condition];
                }
                else {
                    if(! is_null($alias)) {
                        $table = "`$table` AS `$alias`";
                    }
                    $this->inner_join[$table] = $condition;
                }

                return $this;
            }



            public function leftJoin($table, $condition, $alias = null) {
                if($table instanceof SQL) {
                    $this->left_join[$alias] = [$table, $condition];
                }
                else {
                    if(! is_null($alias)) {
                        $table = "`$table` AS `$alias`";
                    }
                    $this->left_join[$table] = $condition;
                }

                return $this;
            }



            public function groupBy() {
                $this->group = array_merge($this->group, func_get_args());
                return $this;
            }



            public function orderBy() {
                $this->order = array_merge($this->order, func_get_args());
                return $this;
            }



            public function clearOrderBy() {
                $this->order = [];
                return $this;
            }



            protected function fieldsList() {
                if(empty($this->fields)) {
                   return "*";
                }

                return $this->listToString($this->fields);
            }

            protected function listToString($array){

                $list = [];
                foreach($array as $f) {
                    if(is_string($f) && $f != "*") {
                        $list[] = "`$f`";
                    }
                    else {
                        $list[] = (string) $f;
                    }
                }

                return implode(", ", $list);


            }



            public function __toString() {
                $table = "";

                if($this->table instanceof SQL) {
                    $this->params += $this->table->getParams();
                    $table = "(". $this->table .") ". $this->alias;
                }
                else {
                    $table = "`". $this->table ."` " . $this->alias ;
                }


                $sql = "SELECT ". $this->calc_rows ." ". $this->distinct ." ". $this->fieldsList() . " FROM ". $table ."\n";

                if(!empty($this->inner_join)) {
                    foreach($this->inner_join as $table => $condition) {
                        if(is_array($condition)) {
                            $derived_table = $condition[0];
                            $condition = $condition[1];
                            $sql .= "INNER JOIN ($derived_table) AS `$table` ON $condition\n";
                            $this->params += $derived_table->getParams();
                        }
                        else {
                            $sql .= "INNER JOIN $table ON $condition\n";
                        }
                    }
                }

                if(!empty($this->left_join)) {
                    foreach($this->left_join as $table => $condition) {
                        if(is_array($condition)) {
                            $derived_table = $condition[0];
                            $condition = $condition[1];
                            $sql .= " LEFT JOIN ($derived_table) AS `$table` ON $condition\n";
                            $this->params += $derived_table->getParams();
                        }
                        else {
                            $sql .= " LEFT JOIN $table ON $condition\n";
                        }
                    }
                }

                if(!empty($this->where)) {
                    $sql .= " WHERE ". implode(' AND ', $this->where) ."\n";
                }

                if(!empty($this->group)) {
                    $sql .= " GROUP BY ". $this->listToString($this->group) ."\n";

                    if(!empty($this->having)) {
                        $sql .= " HAVING ". implode(' AND ', $this->having) ."\n";
                    }
                }

                if(!empty($this->order)) {
                    $sql .= " ORDER BY ". implode(', ', $this->order) ."\n";
                }

                if(!empty($this->limit)) {
                    $sql .= " LIMIT ". implode(', ', $this->limit);
                }

                return $sql;
            }
        }

    }
?>
