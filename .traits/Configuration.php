<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Configuration {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'home_nb_travels' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'home_nb_annonces' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'home_nb_clients_ok' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_fr' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_en' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_es' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_ge' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_it' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'banner_zh' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'review_picture' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_script' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'second_script' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'crisp_guide' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'sh_bearer' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'sh_cron_in_progress' => 
  array (
    'filter' => 257,
  ),
  'press_kit' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'auto_answer_ai' => 
  array (
    'filter' => 257,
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
  'sh_cron_in_progress' => 1,
  'press_kit' => 1,
  'auto_answer_ai' => 1,
  'change_dt' => 1,
  'deleted' => 1,
);
  protected static $_nx_clear_key_on_post = true;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "configuration");

    $sql = \Nx\SQL::query("configuration");

    if(! empty($params["fields"])) {
      $sql->fields($params['fields']);
    }

    if(!empty($filters) && count($filters)) {
      $sql->where($filters);
    }

    if(isset($params['order'])) {
      $sql->orderBy($params['order']);
    }

    if(!empty($params['calc_rows'])) {
      $sql->calcRows();
    }

    $params += ['limit' => "0,100000"];

    $sql->limit($params['limit']);
    $sql->param($bind);


    $params = $bind;

    return $sql;
  }

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array()) {

    $sql = \Nx\SQL::query("configuration");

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

    $sql = \Nx\SQL::delete("configuration");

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

    $sql = \Nx\SQL::update("configuration")->param($params);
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
    $sql = \Nx\SQL::insert("configuration")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Configuration $object) {

  }*/

}

?>
