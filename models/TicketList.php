<?php 
                class TicketList implements \JsonSerializable {
                use \Nx\RestAPI\Traits\TicketList { 
_nx_sqlForList as __nx_sqlForList;
_nx_sqlForDelete as __nx_sqlForDelete;
_nx_sqlForUpdate as __nx_sqlForUpdate;
_nx_sqlForCreate as __nx_sqlForCreate;
_nx_sqlForGet as __nx_sqlForGet;  } 
 
/**
* @access_level: 0
**/
protected static function _nx_sqlForList (Array & $params = array()) {
                    return self::__nx_sqlForList($params);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForDelete (& $id, Array $acl_condition = array()) {
                    return self::__nx_sqlForDelete($id, $acl_condition);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForUpdate ($id, Array  & $params, Array $acl_condition = array() ) {
                    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForCreate (Array  & $params) {
                    return self::__nx_sqlForCreate($params);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForGet (& $id, Array $params = array(), Array $acl_condition = array()) {
                    return self::__nx_sqlForGet($id, $params, $acl_condition);
                    }
 
                    protected function _nx_hide(Array $vars) {
  
                      $db = \Nx\DI::get('db');
                    
                      $ticket_id = $vars['id'];
                      $get_pictures = $db->query("SELECT id,file_name,url,deleted FROM file WHERE type='ticket' AND ticket_id='$ticket_id'")->fetchAll(PDO::FETCH_ASSOC);
                      if (empty($get_pictures)) {
                        $vars['pictures'] = [];
                      } else {
                        $vars['pictures'] = $get_pictures;
                      }
                    
                      return $vars; }  }  ?>