<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait {{className}} {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = {{filter}};
  protected static $_nx_key = "{{ID}}";
  protected static $_nx_required = {{required}};
  protected static $_nx_clear_key_on_post = {{clear_key_on_post}};

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "{{table}}");

    $sql = \Nx\SQL::query("{{table}}");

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

    $sql = \Nx\SQL::query("{{table}}");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    $sql->where("`{{ID}}` = ?")->param($id);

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

    $sql = \Nx\SQL::delete("{{table}}");

    $sql->where("`{{ID}}` = ?")->param($id);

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

    $sql = \Nx\SQL::update("{{table}}")->param($params);
    $sql->where("`{{ID}}` = ?")->param($id);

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
    $sql = \Nx\SQL::insert("{{table}}")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate({{className}} $object) {

  }*/

}

?>
