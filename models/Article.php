<?php 
                class Article implements \JsonSerializable {
                use \Nx\RestAPI\Traits\Article { 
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

  $params['slug'] = APPUP::slug($params['title']);

                    return self::__nx_sqlForUpdate($id, $params, $acl_condition);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForCreate (Array  & $params) {
  $params['slug'] = APPUP::slug($params['title']);
                    return self::__nx_sqlForCreate($params);
                    }

/**
* @access_level: 0
**/
protected static function _nx_sqlForGet (& $id, Array $params = array(), Array $acl_condition = array()) {
                    return self::__nx_sqlForGet($id, $params, $acl_condition);
                    }
 
//protected function _nx_hide(Array $vars) { return $vars; }


    /**
     * Remove an article permanently
     * @access_level: 100
     * @param string $key hash to secure
     * @return bool Sent or not
     **/
    public function removeForSure($key)
    {

        if ($key != 'XMN(g~jcH56q>em') {
            throw new \Exception("Erreur durant l'opération", 3007);
        }

        $db = \Nx\DI::get('db');

        $article_id = $this->id;

        $db->query("DELETE FROM articles WHERE id=$article_id");

        return true;
      }




  }
