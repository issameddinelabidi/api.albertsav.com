<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait LastMessageStat {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'user_id' => 
  array (
    'filter' => 257,
  ),
  'channel_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'user_name' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'total_messages_received' => 
  array (
    'filter' => 257,
  ),
  'messages_read' => 
  array (
    'filter' => 259,
  ),
  'messages_replied_by_host' => 
  array (
    'filter' => 259,
  ),
  'messages_replied_with_ai' => 
  array (
    'filter' => 259,
  ),
  'manual_reply_rate_percent' => 
  array (
    'filter' => 259,
  ),
  'total_reply_rate_percent' => 
  array (
    'filter' => 259,
  ),
);
  protected static $_nx_key = "";
  protected static $_nx_required = array (
  'channel_name' => 1,
  'total_messages_received' => 1,
);
  protected static $_nx_clear_key_on_post = false;

  public static function _nx_getKey() {
    return self::$_nx_key;
  }

  protected static function _nx_sqlForList(Array & $params = array()) {
    $bind = [];

    $filters = self::_nx_prepareFiltersForList($params, $bind, "last_messages_stats");

    $sql = \Nx\SQL::query("last_messages_stats");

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

  protected static function _nx_sqlForGet(& $id, Array $params = array(), Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForDelete(& $id, Array $acl_condition = array())  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForUpdate($id, Array  & $params, Array $acl_condition = array() )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected static function _nx_sqlForCreate(Array  & $params )  {  throw new \Exception('Method Not Allowed', 405);  } 

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(LastMessageStat $object) {

  }*/

}

?>
