<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait WhiteBook {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'traveller_number' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'files' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'creation_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'content' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'title' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'unique_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'user_unique_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
);
  protected static $_nx_key = "";
  protected static $_nx_required = array (
  'type' => 1,
  'name' => 1,
  'creation_date' => 1,
);
  protected static $_nx_clear_key_on_post = false;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "white_book");

    $sql = \Nx\SQL::query("white_book");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    if(!empty($filters) && count($filters)) {
      $sql->where($filters);
    }

    if(isset($params['order'])) {
      $sql->orderBy($params['order']);
    }

    $params += ['limit' => "0,100000"];

    $sql->limit($params['limit']);
    $sql->param($bind);


    $params = $bind;

    return $sql;
  }

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForCreate(Array  & $params )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(WhiteBook $object) {

  }*/

}

?>
