<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Conversation {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'booking_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'property_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'first_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_id' => 
  array (
    'filter' => 257,
  ),
  'last_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'db_message_id' => 
  array (
    'filter' => 257,
  ),
  'message_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'message' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'author' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_read' => 
  array (
    'filter' => 257,
  ),
  'sending_date' => 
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
  'booking_id' => 1,
  'property_id' => 1,
  'first_name' => 1,
  'channel_id' => 1,
  'last_name' => 1,
);
  protected static $_nx_clear_key_on_post = true;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "conversations");

    $sql = \Nx\SQL::query("conversations");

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

    $sql = \Nx\SQL::query("conversations");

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

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForCreate(Array  & $params )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Conversation $object) {

  }*/

}

?>
