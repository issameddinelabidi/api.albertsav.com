<?php 
                class CleaningInventory implements \JsonSerializable {
                use \Nx\RestAPI\Traits\CleaningInventory { 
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
 
                    protected function _nx_hide(array $vars)
                    {
                  
                      global $__LANG__;
                  
                      switch ($__LANG__) {
                        case 'fr':
                          $vars['name'] = $this->name_fr;
                          break;
                  
                        case 'es':
                          $vars['name'] = $this->name_es;
                          break;
                          
                        default:
                          $vars['name'] = $this->name_en;
                          break;
                      }
                  
                      return $vars;
                    }
                    
                    }  ?>