<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Glossary {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
  ),
  'address' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'size' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'floor' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'building_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'key_box_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_elevator' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'arrival_hour' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'leaving_hour' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'early_check_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'late_check_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_deposit' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'deposit_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'deposit_refund' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'nb_couchages' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'equipements_list' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_other_equipement' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'consommables_list' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'extra_prestations_details' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'reglement_list' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'minimum_travel_duration' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'maximum_travel_duration' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'limit_reservation_hour_same_day' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_self_entry' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_parking' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'parking_possibilities' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'wifi_user' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'wifi_password' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'tv_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'bags_deposit_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'trash_location' => 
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
  'address' => 1,
  'size' => 1,
  'floor' => 1,
  'building_code' => 1,
  'key_box_code' => 1,
  'is_elevator' => 1,
  'arrival_hour' => 1,
  'leaving_hour' => 1,
  'early_check_rules' => 1,
  'late_check_rules' => 1,
  'is_deposit' => 1,
  'deposit_rules' => 1,
  'deposit_refund' => 1,
  'nb_couchages' => 1,
  'equipements_list' => 1,
  'is_other_equipement' => 1,
  'consommables_list' => 1,
  'extra_prestations_details' => 1,
  'reglement_list' => 1,
  'minimum_travel_duration' => 1,
  'maximum_travel_duration' => 1,
  'limit_reservation_hour_same_day' => 1,
  'is_self_entry' => 1,
  'is_parking' => 1,
  'parking_possibilities' => 1,
  'wifi_user' => 1,
  'wifi_password' => 1,
  'tv_code' => 1,
  'bags_deposit_rules' => 1,
  'trash_location' => 1,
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

    $filters = self::_nx_prepareFiltersForList($params, $bind, "glossary");

    $sql = \Nx\SQL::query("glossary");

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

    $sql = \Nx\SQL::query("glossary");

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

    $sql = \Nx\SQL::delete("glossary");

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

    $sql = \Nx\SQL::update("glossary")->param($params);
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
    $sql = \Nx\SQL::insert("glossary")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Glossary $object) {

  }*/

}

?>
