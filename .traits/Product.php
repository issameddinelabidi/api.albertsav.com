<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Product {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'picture_id' => 
  array (
    'filter' => 257,
  ),
  'link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_for' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'creation_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'change_dt' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'deleted' => 
  array (
    'filter' => 257,
  ),
);
  protected static $_nx_key = "id";
  protected static $_nx_required = array (
  'id' => 1,
  'picture_id' => 1,
  'link' => 1,
  'is_for' => 1,
  'creation_date' => 1,
  'change_dt' => 1,
  'deleted' => 1,
);
  protected static $_nx_clear_key_on_post = true;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "products");

    $sql = \Nx\SQL::query("products");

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

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array()) {

    $sql = \Nx\SQL::query("products");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    $sql->where("`id` = ?")->param($id);

    if(!empty($acl_condition)) {
      foreach($acl_condition as $f => $v) {
        if(empty(self::$_nx_filter[$f])) {
          continue;
        }

        $sql->where("`$f` = ?")->param($v);
      }
    }

    return $sql;


  }

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array()) {

    $sql = \Nx\SQL::delete("products");

    $sql->where("`id` = ?")->param($id);

    if(!empty($acl_condition)) {
      foreach($acl_condition as $f => $v) {
        if(empty(self::$_nx_filter[$f])) {
          continue;
        }

        $sql->where("`$f` = ?")->param($v);
      }
    }

    return $sql;



  }

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() ) {

    $sql = \Nx\SQL::update("products")->param($params);
    $sql->where("`id` = ?")->param($id);

    if(!empty($acl_condition)) {
      foreach($acl_condition as $f => $v) {
        if(empty(self::$_nx_filter[$f])) {
          continue;
        }

        $sql->where("`$f` = ?")->param($v);
      }
    }

    return $sql;

  }

  protected static function _nx_sqlForCreate(Array  & $params ) {
    $sql = \Nx\SQL::insert("products")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Product $object) {

  }*/

}

?>
