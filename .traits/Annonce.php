<?php

/**
* AUTO GENERATED FILE, DON'T CHANGE IT DIRECTLY !
**/

namespace Nx\RestAPI\Traits;


trait Annonce {
  use \Nx\RestAPI\BaseTrait;

  protected static $_nx_filter = array (
  'id' => 
  array (
    'filter' => 257,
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
  'unique_reference' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'aprobation_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'sav_type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'title' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'address' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'zipcode' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'city' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'country' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'size' => 
  array (
    'filter' => 257,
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
    'filter' => 257,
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
  'early_check_in' => 
  array (
    'filter' => 257,
  ),
  'early_check_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'late_check_out' => 
  array (
    'filter' => 257,
  ),
  'late_check_rules' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_deposit' => 
  array (
    'filter' => 257,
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
    'filter' => 257,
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
  'is_other_consommable' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'extra_prestations' => 
  array (
    'filter' => 257,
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
  'is_other_reglement' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_manager' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'booking_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'airbnb_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'abritel_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'leboncoin_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_centralized_messagerie' => 
  array (
    'filter' => 257,
  ),
  'minimum_travel_duration' => 
  array (
    'filter' => 257,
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
  'month_reservation_average' => 
  array (
    'filter' => 257,
  ),
  'is_automatic_message' => 
  array (
    'filter' => 257,
  ),
  'automatic_message_reception' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_self_entry' => 
  array (
    'filter' => 257,
  ),
  'guide_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'entry_guide_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'refund_political_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_parking' => 
  array (
    'filter' => 257,
  ),
  'parking_possibilities' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'user_makes_sav' => 
  array (
    'filter' => 257,
  ),
  'is_wifi' => 
  array (
    'filter' => 257,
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
  'is_tv_code' => 
  array (
    'filter' => 257,
  ),
  'tv_code' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'is_bags_deposit' => 
  array (
    'filter' => 257,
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
  'other_points' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'coffe_type' => 
  array (
    'filter' => 257,
  ),
  'is_other_coffe_type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'heater_type' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'heater_tips' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'free_note' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_clim' => 
  array (
    'filter' => 257,
  ),
  'is_other_clim' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_electric_dash' => 
  array (
    'filter' => 257,
  ),
  'is_other_electric_dash' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_poi_around' => 
  array (
    'filter' => 257,
  ),
  'is_other_poi_around' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_tv_more_chanels' => 
  array (
    'filter' => 257,
  ),
  'is_other_tv_more_chanels' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_nego_price' => 
  array (
    'filter' => 257,
  ),
  'is_other_nego_price' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'average_ttt' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'have_fan' => 
  array (
    'filter' => 257,
  ),
  'recurring_answers' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'bike_room' => 
  array (
    'filter' => 257,
  ),
  'bike_room_details' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'to_review' => 
  array (
    'filter' => 257,
  ),
  'is_reviewed_by_agent' => 
  array (
    'filter' => 257,
  ),
  'guide_state' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'guide_mode' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'guide_cover' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'video_check_in' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'shop_link' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'tasks_list' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'autonomy_value' => 
  array (
    'filter' => 257,
  ),
  'inventory_list' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'channel_item_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_property_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'beds24_room_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'chatbase_bot_id' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'platform_reference' => 
  array (
    'filter' => 516,
    'flags' => 128,
  ),
  'platform_lang' => 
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
  'unique_id' => 1,
  'user_unique_id' => 1,
  'sav_type' => 1,
  'title' => 1,
  'type' => 1,
  'address' => 1,
  'zipcode' => 1,
  'city' => 1,
  'country' => 1,
  'floor' => 1,
  'arrival_hour' => 1,
  'leaving_hour' => 1,
  'reglement_list' => 1,
  'entry_guide_link' => 1,
  'is_wifi' => 1,
  'trash_location' => 1,
  'coffe_type' => 1,
  'have_fan' => 1,
  'bike_room' => 1,
  'to_review' => 1,
  'is_reviewed_by_agent' => 1,
  'guide_state' => 1,
  'guide_mode' => 1,
  'autonomy_value' => 1,
  'platform_lang' => 1,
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

    $filters = self::_nx_prepareFiltersForList($params, $bind, "annonces");

    $sql = \Nx\SQL::query("annonces");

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

    $sql = \Nx\SQL::query("annonces");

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

    $sql = \Nx\SQL::delete("annonces");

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

    $sql = \Nx\SQL::update("annonces")->param($params);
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
    $sql = \Nx\SQL::insert("annonces")->param($params);


    return $sql;
  }

  protected function _nx_hide(Array $vars) {
    return $vars;
  }

  /*protected static function _nx_postCreate(Annonce $object) {

  }*/

}

?>
