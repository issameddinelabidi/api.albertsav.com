<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Booking {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'user_unique_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_id' => 
  array (
    'filter' => 257,
  ),
  'property_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'booking_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'last_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'platform' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'phone' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'booking_start_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'booking_end_date' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'temperature' => 
  array (
    'filter' => 257,
  ),
  'is_processed' => 
  array (
    'filter' => 257,
  ),
  'prom_message_sent' => 
  array (
    'filter' => 257,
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
  'user_unique_id' => 1,
  'channel_id' => 1,
  'property_id' => 1,
  'booking_id' => 1,
  'first_name' => 1,
  'last_name' => 1,
  'platform' => 1,
  'booking_start_date' => 1,
  'booking_end_date' => 1,
  'temperature' => 1,
  'is_processed' => 1,
  'prom_message_sent' => 1,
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

    $filters = self::_nx_prepareFiltersForList($params, $bind, "bookings");

    $sql = \Nx\SQL::query("bookings");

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

    $sql = \Nx\SQL::query("bookings");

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

    $sql = \Nx\SQL::delete("bookings");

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

    $sql = \Nx\SQL::update("bookings")->param($params);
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
    $sql = \Nx\SQL::insert("bookings")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Booking $object) {

  }*/

}

?>
