<?php 

function allDeviceFeatures($tenantId) {
    global $conn;
    $sql = "SELECT df.name as name, pin_number, allow_automatic_management, 
              df.enabled, df.device_type_feature_id, df.device_feature_id, df.created, 
              last_known_device_value, 
              last_known_device_modified, 
              df.value,
              digest_bit_position, 
              color
            FROM device_feature df 
            JOIN device_type_feature dtf 
              ON df.device_type_feature_id=dtf.device_type_feature_id AND df.tenant_id=dtf.tenant_id WHERE df.tenant_id=" . intval($tenantId);
    $result = mysqli_query($conn, $sql);
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      return $rows;
    }
}

function allWeatherConditions($tenantId) {
  global $conn;
  $sql = "SELECT *
          FROM weather_condition
          WHERE tenant_id=" . intval($tenantId);
  $result = mysqli_query($conn, $sql);
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    return $rows;
  }
}

function deviceFeatures($deviceId) {
  global $user;
  $table = "device_feature";
  $sql = "SELECT df.name as name, color, digest_bit_position, pin_number, allow_automatic_management, df.enabled, df.device_type_feature_id, df.device_feature_id, df.created, last_known_device_value, last_known_device_modified, df.value  
          FROM " . $table . " df 
          JOIN device_type_feature dtf 
            ON df.device_type_feature_id=dtf.device_type_feature_id AND df.tenant_id=dtf.tenant_id WHERE df.tenant_id=<tenant_id/>";
  //echo $sql;
  if($deviceId){
    $sql .= " AND df.device_id=" . intval($deviceId);

  }
  $result = replaceTokensAndQuery($sql, $user);
  $out = "";
  $out .= "<div class='listtitle'>Your " . $table . "s</div>\n";
  $additionalValueQueryString = "";
  foreach($_REQUEST as $key=>$value){ //slurp up values passed in
    if(endsWith($key, "_id")){
      $additionalValueQueryString .= "&" . $key . "=" . urlencode($value);
    }
  }
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . $additionalValueQueryString . "'>Create</a></div> a new device feature</div>\n";
  //$out .= "<hr style='width:100px;margin:0'/>\n";
  $headerData = array(
    [
      'label' => 'enabled',
      'name' => 'enabled',
      'changeable' => true,
      'accent_color' => "red",
      'type' => 'bool'
    ],
    [
      'label' => 'name',
      'name' => 'name' 
    ],
    [
      'label' => 'pin number',
      'name' => 'pin_number' 
    ],
    [
      'label' => 'device type feature id',
      'name' => 'device_type_feature_id' 
    ],
    [
      'label' => 'auto-manage',
      'name' => 'allow_automatic_management',
      'changeable' => true,
      'accent_color' => "red",
      'type' => 'bool'
    ],
    [
	    'label' => 'color',
      'changeable' => true,
      'type' => 'color',
      'name' => 'color'
	  ],
    [
      'label' => 'power on',
      'name' => 'value',
      'changeable' => true,
      'accent_color' => "blue",
      'type' => 'bool'
    ],
    [
      'label' => 'device feature id',
      'name' => 'device_feature_id' 
    ],
    [
      'label' => 'created',
      'name' => 'created' 
    ],
    [
      'label' => 'last known device value',
      'name' => 'last_known_device_value'
    ],
    [
      'label' => 'last known device modified',
      'name' => 'last_known_device_modified',
      "type" => "datetime",
      "function" => 'timeAgo("<last_known_device_modified/>")'
    ],
    );
    $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a>  | ";
    $toolsTemplate .= "<a href='?action=log&table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>View Log</a>  | ";
    $toolsTemplate .= deleteLink($table, $table. "_id" ); 
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
    }
    return $out;  
}

function timeScales() {
  $out = json_decode('[
    {"text":"hour","value":"hour", "period_size": 1, "period_scale": "hour", "initial_offset": 0},
    {"text":"three-hour","value":"three-hour", "period_size": 3, "period_scale": "hour", "initial_offset": 0},
    {"text":"day","value":"day", "period_size": 1, "period_scale": "day", "group_by": "YEAR(recorded), DAYOFYEAR(recorded), HOUR(recorded), MINUTE(recorded)"},
    {"text":"week","value":"week", "period_size": 7, "period_scale": "day", "group_by": "YEAR(recorded), DAYOFYEAR(recorded), HOUR(recorded), FLOOR(MINUTE(recorded)/30)"},
    {"text":"month","value":"month", "period_size": 1, "period_scale": "month", "group_by": "YEAR(recorded), DAYOFYEAR(recorded), FLOOR(HOUR(recorded))"},
    {"text":"three-month","value":"three-month", "period_size": 3, "period_scale": "month", "group_by": "YEAR(recorded), DAYOFYEAR(recorded), FLOOR(HOUR(recorded)/2)"},
    {"text":"year","value":"year", "period_size": 1, "period_scale": "year", "group_by": "YEAR(recorded), DAYOFYEAR(recorded), FLOOR(HOUR(recorded)/6)" }
  ]', true);
  return $out;
}

function codeTemplates() {
  global $user;
  $tenantId = $user["tenant_id"];
  $table = "code_template";
  $pk = gvfw($table . "_id");
 
  $sql = "SELECT * FROM " . $table . " WHERE tenant_id=<tenant_id/>";
  $result = replaceTokensAndQuery($sql, $user);
  //echo $sql;
  $out = "";
  $out .= "<div class='listtitle'>Your " . $table . "s</div>\n";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new " . $table  . "</div>\n";
 
 
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
 
	  ],
    [
	    'label' => 'modified',
      'name' => "modified",
      'type' => 'read_only',
 
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
 
	  ],
		[
	    'label' => 'content',
      'name' => 'content',
      'width' => 400,
      'height'=> 400,
 
	  ],
		[
	    'label' => 'language',
      'name' => 'language',
      'type'=> 'select',
      'values'=> ["C", "Python", "Javascript", "SQL", "HTML"],
 
	  ],
    [
	    'label' => 'enabled',
      'accent_color' => "red",
      'name' => 'enabled',
      'type' => 'bool',
 
	  ]
    );
    $toolsTemplate = "<div class='listtools'>";
    $toolsTemplate .= "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
    $toolsTemplate .= " | " . deleteLink($table, $table ."_id" ); 
    $toolsTemplate .= "</div>";
    //echo $toolsTemplate;
    
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      //var_dump($rows);
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
    }
    return $out;
}


function devices() {
  global $user;
  $table = "device";
  $sql = "SELECT *   FROM " . $table . " d  WHERE tenant_id=<tenant_id/>";
  
  //the uptime calculation here was a little too slow
  //$sql = "SELECT *, (SELECT millis from device_log dl WHERE d.device_id = dl.device_id  ORDER BY device_log_id DESC LIMIT 0,1) as millis    FROM " . $table . " d  WHERE tenant_id=<tenant_id/>";
  //echo $sql;
  $result = replaceTokensAndQuery($sql, $user);
  $out = "";
  $out .= "<div class='listtitle'>Your " . $table . "s</div>\n";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new " . $table  . "</div>\n";
  
  //$out .= "<hr style='width:100px;margin:0'/>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
      'label' => 'name',
      'name' => 'name' 
    ],
    [
      'label' => 'location name',
      'name' => 'location_name' 
    ],
    /*
    [
      'label' => 'millis',
      'name' => 'millis',
 
    ],
 
    [
      'label' => 'uptime',
      'name' => 'millis',
      'function' => 'timeAgoMillis("<millis/>", "")'
    ],
       */
    [
      'label' => 'ip address',
      'name' => 'ip_address' 
    ],
    [
      'label' => 'last poll',
      'name' => 'last_poll',
      'function' => 'timeAgo("<last_poll/>")'
    ],
    [
	    'label' => 'color',
      'type' => 'color',
      'changeable' => true,
      'name' => 'color'
	  ],
    );
    $toolsTemplate = "<div class='listtools' style='border-color:<color/>'>";
    $toolsTemplate .= "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit</a> ";
    $toolsTemplate .= " | <a href='?table=device_feature&device_id=<" . $table . "_id/>'>Features</a>";
    $toolsTemplate .= " | <a href='?table=configuration_value&device_id=<" . $table . "_id/>'>Config</a>";
    $toolsTemplate .= " | <a href='index.php?location_id=<" . $table . "_id/>'>Weather Graph</a>";
    $toolsTemplate .= " | <a href='?table=device_column_map&device_id=<" . $table . "_id/>'>Graph Columns</a>";
    $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
    $toolsTemplate .= "</div>";
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", true, "");
      }
    }
    return $out;

}

function reports() {
  global $user;
  $table = "report";
  $sql = "SELECT *  FROM " . $table . "  WHERE tenant_id=<tenant_id/>";
  //echo $sql;
  $result = replaceTokensAndQuery($sql, $user);
  $out = "";
  $out .= "<div class='listtitle'>Your " . $table . "s</div>\n";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new " . $table  . "</div>\n";
  
  //$out .= "<hr style='width:100px;margin:0'/>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
      'label' => 'name',
      'name' => 'name' 
    ],
    [
      'label' => 'role',
      'name' => 'role' 
    ],
    [
      'label' => 'created',
      'name' => 'created' 
    ],
    [
      'label' => 'modified',
      'name' => 'modified' 
    ],
    );
    $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>&action=fetch'>Run</a>";
    if($user["role"] == "super") {
      $toolsTemplate .= " | <a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
      $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
    }
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
    }
    return $out;

}

function weatherConditions() {
  global $users;
  $table = "weather_condition";
  $sql = "SELECT *  FROM " . $table . "  WHERE tenant_id=<tenant_id/>";
  //echo $sql;
  $result = replaceTokensAndQuery($sql, $user);
  $out = "";
  $out .= "<div class='listtitle'>Your " . $table . "s</div>\n";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new " . $table  . "</div>\n";
  
  //$out .= "<hr style='width:100px;margin:0'/>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
      'label' => 'name',
      'name' => 'name' 
    ],
    [
      'label' => 'relative brightness',
      'name' => 'relative_brightness' 
    ],
    [
      'label' => 'relative precipitation',
      'name' => 'relative_precipitation' 
    ],
    [
      'label' => 'color',
      'name' => 'color',      
      'changeable' => true,
      'type' => 'color'
    ],
    );
    $toolsTemplate = "";
 
    $toolsTemplate .= "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
    $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
 
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
    }
    return $out;
}

function editWeatherCondition($error) {
  global $user;
  $table = "weather_condition";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save weather condition";
  if($pk  == ""  && $_POST) {
 
    $submitLabel = "create weather condition";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'created',
      'name' => 'created',
      'type' => 'read_only',
	    'value' => gvfa("created", $source), 
      'error' => gvfa('created', $error)
	  ],
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error),
      'error' => gvfa($table . "_id", $error)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 200,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'description',
      'name' => 'description',
      'width' => 400,
	    'value' => gvfa("description", $source), 
      'error' => gvfa('description', $error)
	  ],
		[
	    'label' => 'relative brightness',
      'name' => 'relative_brightness',
      "type" => "number",
      'width' => 100,
	    'value' => gvfa("relative_brightness", $source), 
      'error' => gvfa('relative_brightness', $error)
	  ],
		[
	    'label' => 'relative precipitation',
      'name' => 'relative_precipitation',
      "type" => "number",
      'width' => 100,
	    'value' => gvfa("relative_precipitation", $source), 
      'error' => gvfa('relative_precipitation', $error)
	  ],
    [
	    'label' => 'average temperature',
      'name' => 'average_temperature',
      "type" => "number",
      'width' => 100,
	    'value' => gvfa("average_temperature", $source), 
      'error' => gvfa('average_temperature', $error)
	  ],
    [
	    'label' => 'average pressure',
      'name' => 'average_pressure',
      "type" => "number",
      'width' => 100,
	    'value' => gvfa("average_pressure", $source), 
      'error' => gvfa('average_pressure', $error)
	  ],
    [
	    'label' => 'average humidity',
      'name' => 'average_humidity',
      "type" => "number",
      'width' => 100,
	    'value' => gvfa("average_humidity", $source), 
      'error' => gvfa('average_humidity', $error)
	  ],
		[
	    'label' => 'color',
      'name' => 'color',
      "type" => "color",
	    'value' => gvfa("color", $source), 
      'error' => gvfa('color', $error)
	  ]
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function mergeValues($dataArray, $valuesArray) {
  foreach ($dataArray as &$item) {
      if (isset($valuesArray[$item['name']])) {
          $item['value'] = $valuesArray[$item['name']];
      }
  }
  return $dataArray;
}

function copyValuesFromSourceToDest($dest, $source) {
  // Create an associative array from the source array for quick lookup
  $sourceValues = [];
  foreach ($source as $srcItem) {
      if (isset($srcItem['name']) && isset($srcItem['value'])) {
          $sourceValues[$srcItem['name']] = $srcItem['value'];
      }
  }
  // Update the dest array with values from the source array
  foreach ($dest as &$destItem) {
      if (isset($destItem['name']) && isset($sourceValues[$destItem['name']])) {
          $destItem['value'] = $sourceValues[$destItem['name']];
      }
  }
  return $dest;
}

function users(){
  global $conn, $user;
  $table = "user";
  $out = "<div class='listheader'>Users</div>";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new user</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
		[
	    'label' => 'email',
      'name' => 'email'
	  ] ,
    [
	    'label' => 'expired',
      'name' => 'expired'
	  ],
		[
	    'label' => 'role',
      'name' => 'role'
    ],
		[
	    'label' => 'created',
      'name' => 'created'
	  ] 
    );
 
  $sql = "SELECT * FROM " . $table . " ORDER BY created DESC";
  $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
  $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
  $result = mysqli_query($conn, $sql);
  
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      // genericTable($rows, $headerData, $toolsTemplate, null,  $table, $table . "_id", false);
      $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", true, "");
    }
    
  }
  return $out;
}

function editUser($error){
  global $conn;
  $table = "user";
  $pk = gvfw($table . "_id");
  
  
  $submitLabel = "save user";
  if($pk  == "") {
    $submitLabel = "create user";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk);
    $result = mysqli_query($conn, $sql);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
      'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
      'label' => 'full name',
      'name' => 'full_name',
      'value' => gvfa("full_name", $source), 
      'error' => gvfa('full_name', $error)
    ],
		[
	    'label' => 'email',
      'name' => 'email',
      'type' => 'text',
      'value' => gvfa("email", $source)
	  ],
    [
	    'label' => 'password',
      'name' => 'password',
      'type' => 'plaintext_password',
      'value' => gvfa("password", $source)
	  ] ,
    [
	    'label' => 'expired',
      'name' => 'expired',
      'type' => 'datetime',
      'value' => gvfa("expired", $source)
	  ] ,
    [
	    'label' => 'role',
      'name' => 'role',
      'type' => 'select',
      'value' => gvfa("role", $source),
      'values'=> availableRoles()
	  ],
		[
	    'label' => 'created',
      'name' => 'created',
      'type' => 'datetime',
      'value' => gvfa("created", $source)
    ],
    [
	    'label' => 'Preferences',
      'name' => 'preferences',
      'type' => 'json',
      'value' => gvfa("preferences", $source),
      'template'=>getPreferencesTemplateJson()
      //'template'=>" [{\"name\":\"test\", \"label\":\"DDDD\",\"type\":\"array\",\"template\":{\"name\":\"schmalue\",\"label\":\"stencg\",\"type\":\"array\",\"template\":{\"name\":\"valuee\"}}}, {\"name\":\"device_id\", \"type\":\"select\",\"values\":\"SELECT device_id, name AS text FROM device ORDER BY name\", \"label\":\"default device\"}, {\"name\":\"specific_entities\",\"label\":\"specific entities config\",\"width\":500,\"height\":100}   ]"
    ],
    [
	    'label' => 'tenants',
      'name' => 'tenant_id',
      'type' => 'many-to-many',
      'mapping_table' => 'tenant_user',
 
	    'value' => gvfa("tenant_id", $source), 
      'error' => gvfa("tenant_id", $error),
      'item_tool' => 'tenantTool',
      'values' => "SELECT 
              t.tenant_id, 
              t.name AS 'text', 
              MAX(tu.user_id = " . $pk . ") AS has
          FROM 
              tenant t
          LEFT JOIN 
              tenant_user tu
          ON 
              t.tenant_id = tu.tenant_id 
          GROUP BY 
              t.tenant_id, t.name
          ORDER BY 
              t.name ASC;"
	  ] 
  );
 
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function tenants(){
  global $conn, $user;
  $table = "tenant";
  $out = "<div class='listheader'>Users</div>";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new user</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
		[
	    'label' => 'name',
      'name' => 'name'
	  ] ,
    [
	    'label' => 'expired',
      'name' => 'expired'
	  ],
		//[
	  //  'label' => 'role',
    //  'name' => 'role'
    //],
		[
	    'label' => 'created',
      'name' => 'created'
	  ] 
    );
  if($user["role"] == "super"){
    $sql = "SELECT * from " . $table . " ORDER BY name ASC";
  } else if($user["role"] == "admin"){
    $sql = "SELECT * from " . $table . " t JOIN tenant_user tu ON t.tenant_id=tu.tenant_id WHERE tu.user_id=" . intval($user["user_id"]) . " AND tu.tenant_id=" . intval($user["tenant_id"]) . " ORDER BY t.name";
 
  }
  //echo $sql;
  $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
  $toolsTemplate .= " | <a href='?table=api_credential'>API Credentials</a> ";
  $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
  $result = mysqli_query($conn, $sql);
  
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      // genericTable($rows, $headerData, $toolsTemplate, null,  $table, $table . "_id", $sql);
      $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", true, "");
    }
    
  }
  return $out;
}

function editTenant($error){
  global $conn, $user;
  $table = "tenant";
  $pk = gvfw($table . "_id");
  $source = null;
  
  $submitLabel = "save tenant";
  if($pk  == "") {
    $submitLabel = "create tenant";
    $source = $_POST;
  } else {
    if ($user["role"] == "super"){
      $sql = "SELECT * from " . $table . " WHERE  " . $table . "_id=" . intval($pk);
    } else {
      $sql = "SELECT * from " . $table . " t JOIN tenant_user tu ON t.tenant_id=tu.tenant_id WHERE tu.user_id=" . $user["user_id"] . " AND  t." . $table . "_id=" . intval($pk);
    }
    
    $result = mysqli_query($conn, $sql);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
      'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
 
    [
	    'label' => 'name',
      'name' => 'name',
      'type' => 'text',
      'value' => gvfa("name", $source)
	  ] ,
    [
	    'label' => 'latitude',
      'name' => 'latitude',
      'type' => "number",
      'width' => 200,
	    'value' => gvfa("latitude", $source), 
      'error' => gvfa('latitude', $error)
	  ],
    [
	    'label' => 'longitude',
      'name' => 'longitude',
      'type' => "number",
      'width' => 200,
	    'value' => gvfa("longitude", $source), 
      'error' => gvfa('longitude', $error)
	  ],
    [
	    'label' => 'about',
      'name' => 'about',
      'type' => 'text',
      'width' => 400,
      'height'=> 50,
      'value' => gvfa("about", $source)
	  ] ,
    [
	    'label' => 'expired',
      'name' => 'expired',
      'type' => 'datetime',
      'value' => gvfa("expired", $source)
	  ] 
    ,
    [
	    'label' => 'storage_password',
      'name' => 'storage_password',
      'type' => 'text',
      'value' => gvfa("storage_password", $source)
	  ] 
    ,
    [
	    'label' => 'Preferences',
      'name' => 'preferences',
      'type' => 'json',
      'value' => gvfa("preferences", $source),
      'template'=> getPreferencesTemplateJson()

      //'template'=>" [{\"name\":\"test\", \"label\":\"DDDD\",\"type\":\"array\",\"template\":{\"name\":\"schmalue\",\"label\":\"stencg\",\"type\":\"array\",\"template\":{\"name\":\"valuee\"}}}, {\"name\":\"device_id\", \"type\":\"select\",\"values\":\"SELECT device_id, name AS text FROM device ORDER BY name\", \"label\":\"default device\"}, {\"name\":\"specific_entities\",\"label\":\"specific entities config\",\"width\":500,\"height\":100}   ]"
    ]
    

  );
  //only allow super users to manage users belonging to a tenant
  if($user["role"] == "super" || $user["role"] == "admin"){ //it's okay if admins can see other users on the server and can add or subtract them from their tenant
    $formData[] =
    [
	    'label' => 'users',
      'name' => 'user_id',
      'type' => 'many-to-many',
      'mapping_table' => 'tenant_user',
 
	    'value' => gvfa("user_id", $source), 
      'error' => gvfa("user_id", $error),
      'item_tool' => 'userTool',
      'values' => "SELECT 
              u.user_id, 
              u.email AS 'text', 
              MAX(tu.tenant_id = " . $pk . ") AS has
          FROM 
              user u
          LEFT JOIN 
              tenant_user tu
          ON 
              u.user_id = tu.user_id 
 
          GROUP BY 
              u.user_id, u.email
          ORDER BY 
              u.email ASC;"
	  ];

  }
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function editDeviceFeature($error) {
  global $user;
  $tenantId = $user["tenant_id"];
  $table = "device_feature";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save device feature";
  if($pk  == "") {
    $submitLabel = "create device feature";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
 
  if($record = valueExistsElsewhere($table, gvfa("digest_bit_position", $source), "digest_bit_position", $table . "_id", $pk, $tenantId, true)) {
    $error["digest_bit_position"] = gvfa("digest_bit_position", $source) . " is used in " .  $record["name"] . ".";
  }
  
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source), 
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
	    'value' => gvfa("created", $source)
	  ],
    [
	    'label' => 'user modified',
      'name' => "modified",
      'type' => 'read_only',
	    'value' => gvfa("modified", $source)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'description',
      'name' => 'description',
      'width' => 400,
      'height'=> 50,
	    'value' => gvfa("description", $source), 
      'error' => gvfa('description', $error)
	  ],
	  [
	    'label' => 'color',
      'changeable' => true,
      'type' => 'color',
      'name' => 'color',
      'value' => gvfa("color", $source), 
      'error' => gvfa('color', $error)
	  ],
    [
	    'label' => 'device feature type',
      'name' => 'device_type_feature_id',
      'type' => 'select',
	    'value' => gvfa("device_type_feature_id", $source), 
      'error' => gvfa("device_type_feature_id", $error),
      'values' => "SELECT device_type_feature_id, name as 'text' FROM device_type_feature WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
	  ] ,
    [
	    'label' => 'enabled',
      'accent_color' => "red",
      'name' => 'enabled',
      'type' => 'bool',
	    'value' => gvfa("enabled", $source), 
      'error' => gvfa('enabled', $error)
	  ],

    [
	    'label' => 'value',
      'accent_color' => "blue",
      'name' => 'value',
      'type' => 'number',
      'width' => 100,
	    'value' => gvfa("value", $source), 
      'error' => gvfa('value', $error)
	  ],
    [
	    'label' => 'device',
      'name' => 'device_id',
      'type' => 'select',
	    'value' => gvfa("device_id", $source), 
      'error' => gvfa("device_id", $error),
      'values' => "SELECT device_id, name as 'text' FROM device WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
	  ] ,
    [
	    'label' => 'allow automation',
      'accent_color' => "red",
      'name' => 'allow_automatic_management',
      'type' => 'bool',
	    'value' => gvfa("allow_automatic_management", $source), 
      'error' => gvfa('allow_automatic_management', $error)
	  ],
    [
	    'label' => 'temporary automation suspension time (in hours)',
      'name' => 'restore_automation_after',
      'type' => 'number',
	    'value' => gvfa("restore_automation_after", $source), 
      'error' => gvfa('restore_automation_after', $error)
	  ],
    [
	    'label' => 'when automation was suspended',
      'name' => 'automation_disabled_when',
      'type' => 'datetime',
	    'value' => gvfa("automation_disabled_when", $source), 
      'error' => gvfa('automation_disabled_when', $error)
	  ],
 
     [
	    'label' => 'digest bit position',
      'name' => 'digest_bit_position',
      'type' => 'select',
	    'value' => gvfa("digest_bit_position", $source), 
      'error' => gvfa("digest_bit_position", $error),
      //if(valueExistsElsewhere($table, $source, "digest_bit_position", $table . "_id", $pk, $tenantId)) {
      'frontend_validation' => "valueExistsElsewhere('" . $table . "','" . 'digest_bit_position' . "','" . $table . "_id','" . gvfa($table . "_id", $source) . "','name')",
      'range' => "0...31"
	  ],
    [
	    'label' => 'management rules',
      'name' => 'management_rule_id',
      'type' => 'many-to-many',
      'mapping_table' => 'device_feature_management_rule',
      'counting_column' => 'management_priority',
	    'value' => gvfa("management_rule_id", $source), 
      'error' => gvfa("management_rule_id", $error),
      'item_tool' => 'managementRuleTool',
      //SELECT m.management_rule_id, name as 'text', (d.device_feature_id IS NOT NULL) AS has FROM management_rule m LEFT JOIN device_feature_management_rule d ON m.management_rule_id=d.management_rule_id AND   m.tenant_id=d.tenant_id WHERE d.device_feature_id IS NULL OR d.device_feature_id=3 AND m.tenant_id='1'  ORDER BY m.name ASC
      //SELECT m.management_rule_id, name as 'text', (d.device_feature_id = 3) AS has FROM management_rule m LEFT JOIN device_feature_management_rule d ON m.management_rule_id=d.management_rule_id AND   m.tenant_id=d.tenant_id group by m.management_rule_id, name   ORDER BY m.name ASC 
      'values' => "SELECT 
                      m.management_rule_id, 
                      m.name AS 'text', 
                      MAX(CASE WHEN d.device_feature_id = " . $pk . " AND d.tenant_id = " . $tenantId . " THEN 1 ELSE 0 END) AS has
                  FROM 
                      management_rule m
                  LEFT JOIN 
                      device_feature_management_rule d 
                  ON 
                      m.management_rule_id = d.management_rule_id 
                      AND m.tenant_id = d.tenant_id
                  WHERE 
                      m.tenant_id = " . $tenantId . " 
                  GROUP BY 
                      m.management_rule_id, m.name
                  ORDER BY 
                      m.name ASC;"
	  ] 
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function editCodeTemplate($error) {
  global $user;
  $tenantId = $user["tenant_id"];
  $table = "code_template";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save code template";
  if($pk  == "") {
    $submitLabel = "create code template";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  
 
  
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
	    'value' => gvfa("created", $source)
	  ],
    [
	    'label' => 'modified',
      'name' => "modified",
      'type' => 'read_only',
	    'value' => gvfa("modified", $source)
	  ],
		[
	    'label' => 'token',
      'name' => 'token',
      'width' => 400,
	    'value' => gvfa("token", $source), 
      'error' => gvfa('token', $error)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'content',
      'name' => 'content',
      'width' => 400,
      'height'=> 400,
	    'value' => gvfa("content", $source), 
      'error' => gvfa('content', $error)
	  ],
		[
	    'label' => 'language',
      'name' => 'language',
      'type'=> 'select',
      'values'=> ["C", "Python", "Javascript", "SQL", "HTML"],
	    'value' => gvfa("language", $source), 
      'error' => gvfa('language', $error)
	  ],
    [
	    'label' => 'enabled',
      'accent_color' => "red",
      'name' => 'enabled',
      'type' => 'bool',
	    'value' => gvfa("enabled", $source), 
      'error' => gvfa('enabled', $error)
	  ]
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function editCommandType($error) {
  global $user;
  $tenantId = $user["tenant_id"];
  $table = "command_type";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save command type";
  if($pk  == "") {
    $submitLabel = "create command type";
    $source = $_POST;
  } else {
    $sql = "SELECT * from " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
	    'value' => gvfa("created", $source)
	  ],
    [
	    'label' => 'Name',
      'name' => "name",
      'type' => 'string',
	    'value' => gvfa("name", $source), 
      'error' => gvfa("name", $error),
	  ],
    [
	    'label' => 'Associated Table',
      'name' => "associated_table",
      'type' => 'select',
	    'value' => gvfa("associated_table", $source), 
      'error' => gvfa("associated_table", $error),
      'change-function' => "getColumnsForTable('associated_table', 'value_column', 'name_column')",
      'values' => schemaTables()
	  ],
  
    [
	    'label' => 'Value Column',
      'name' => "value_column",
      'type' => 'select',
	    'value' => gvfa("value_column", $source), 
      'error' => gvfa("value_column", $error),
      'values' => getColumns(gvfa("associated_table", $source))
	  ],
    [
	    'label' => 'Name Column',
      'name' => "name_column",
      'type' => 'select',
	    'value' => gvfa("name_column", $source), 
      'error' => gvfa("name_column", $error),
      'values' => getColumns(gvfa("associated_table", $source))
	  ],
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function commandTypes($user, $deviceId){
  $table = "command_type";
  $out = "<div class='listheader'>Command Types</div>";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a command</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
		[
	    'label' => 'name',
      'name' => 'name'
	  ],
		[
	    'label' => 'associated table',
      'name' => 'associated_table'
	  ],
    [
	    'label' => 'value column',
      'name' => 'value_column'
	  ],
    [
	    'label' => 'created',
      'name' => 'created'
	  ] ,
    );
    $sql = "SELECT * from command_type WHERE tenant_id =<tenant_id/> ORDER BY name DESC";
    $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
    $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
    $result = replaceTokensAndQuery($sql, $user);
   
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      //var_dump($rows);
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
      
    }
    return $out;
}


function editCommand($error) {
  global $user;
  $tenantId = $user["tenant_id"];
  $table = "command";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save command";
  if($pk  == "") {
    $submitLabel = "create command";
    $source = $_POST;
  } else {
    $sql = "SELECT * from " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $script = "getValuesFromCommandTypeTable('command_type_id', 'command_value')";
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
	    'value' => gvfa("created", $source)
	  ],
      
    [
	    'label' => 'Device',
      'accent_color' => "red",
      'name' => 'device_id',
      'type' => 'select',
	    'value' => gvfa("device_id", $source), 
      'error' => gvfa('device_id', $error),
      'values' => "SELECT device_id, name as 'text' FROM device WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
	  ],
    [
	    'label' => 'Command Type',
      'name' => "command_type_id",
      'type' => 'select',
	    'value' => gvfa("command_type_id", $source), 
      'error' => gvfa("command_type_id", $error),
      'values' => "SELECT command_type_id, name as 'text' FROM command_type WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
      'change-function' => $script,
	  ],
 

    [
	    'label' => 'Command Value',
      'name' => "command_value",
      'type' => 'string',
	    'value' => gvfa("command_value", $source), 
      'error' => gvfa("command_value", $error),
	  ],
    [
	    'label' => 'done',
      'accent_color' => "red",
      'name' => 'done',
      'type' => 'bool',
	    'value' => gvfa("done", $source), 
      'error' => gvfa('done', $error)
	  ],
    );
  $form = genericForm($formData, $submitLabel, "Saving command...", $script);
  return $form;
}

function commands($tenantId, $deviceId){
  $table = "command";
  $out = "<div class='listheader'>Commands</div>";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a command</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
		[
	    'label' => 'command type',
      'name' => 'command'
	  ] ,
    [
	    'label' => 'device',
      'name' => 'device'
	  ] ,
    [
	    'label' => 'command value',
      'name' => 'command_value'
	  ] ,
    [
	    'label' => 'done',
      'name' => 'done',
      'type' => 'bool',
      'changeable' => true
	  ] ,
    [
      'label' => 'performed',
      'name' => 'performed',
       'function' => 'timeAgo("<performed/>")'
    ],
		[
	    'label' => 'created',
      'name' => 'created'
	  ] 
    );
 
  $sql = "SELECT c.name AS command, d.name AS device, t.command_id, t.done, t.created, performed, command_value, associated_table, value_column FROM " . $table . " t 
  LEFT JOIN command_type c ON t.command_type_id = c.command_type_id  AND t.tenant_id = c.tenant_id 
  LEFT JOIN device d ON t.device_id = d.device_id  AND t.tenant_id = d.tenant_id
  WHERE t.tenant_id =<tenant_id/> ORDER BY t.created DESC";
  $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
  $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
  $result = replaceTokensAndQuery($sql, $user);
 
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
    }
    
  }
  return $out;
}

function deviceColumnMaps($deviceId){
  global $user;
  $table = "device_column_map";
  $out = "<div class='listheader'>Device Column Maps</div>";
  $out .= "<div class='listtools'>";
  $out .= "<div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "&device_id=" . $deviceId . "'>Create</a></div> a device column map</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
	    'label' => 'graph',
      'changeable' => true,
      'type' => "checkbox",
      'name' => 'include_in_graph'
	  ] ,
    [
	    'label' => 'sort order',
      'changeable' => true,
      'type' => "number",
      'name' => 'sort_order'
	  ] ,
    [
	    'label' => 'color',
      'changeable' => true,
      'type' => 'color',
      'name' => 'color'
	  ] ,
		[
	    'label' => 'table',
      'name' => 'table_name'
	  ] ,
    [
	    'label' => 'column',
      'name' => 'column_name'
	  ] ,
    [
	    'label' => 'display',
      'name' => 'display_name'
	  ] ,
		[
	    'label' => 'created',
      'name' => 'created'
	  ] 
    );
 
  $sql = "SELECT * FROM " . $table . "    WHERE tenant_id =<tenant_id/>";
  if($deviceId) {
    $sql .= " AND device_id = " . intval($deviceId);  
  }
  $sql .= " ORDER BY created DESC";
  //echo $sql;
  $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
  $toolsTemplate .= " | " . deleteLink($table, $table. "_id", "device_id=" . $deviceId); 
  $result = replaceTokensAndQuery($sql, $user);
 
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
    }
    
  }
  $out .= "<div class='basicbutton'><a href='index.php?location_id=" . $deviceId  . "'>See Graph</a></div><br/>";
  return $out;
}

function editDeviceColumnMap($error, $deviceId) {
  global $user;
  $table = "device_column_map";
  $tenantId  = $user["tenant_id"];
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save device column map";
  if($pk  == "") {
    $submitLabel = "create device column map";
    $source = $_POST;
  } else {
    $sql = "SELECT * from " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
 
    if($deviceId != ""){
      $sql .= " AND device_id=" . intval($deviceId);
    }
    //echo $sql;
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
   
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'include in graph',
      'name' => "include_in_graph",
      'type' => 'checkbox',
	    'value' => gvfa("include_in_graph", $source)
	  ],
    [
	    'label' => 'sort order',
      'type' => "int",
      'name' => 'sort_order',
      'value' => gvfa("sort_order", $source)
	  ] ,
    [
	    'label' => 'color',
      'type' => 'color',
      'name' => 'color',
      'value' => gvfa("color", $source)
	  ] ,
    [
	    'label' => 'Device',
      'accent_color' => "red",
      'name' => 'device_id',
      'type' => 'select',
	    'value' => gvfa("device_id", $source), 
      'error' => gvfa('device_id', $error),
      'values' => "SELECT device_id, name as 'text' FROM device WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
	  ],
    [
	    'label' => 'Associated Table',
      'name' => "table_name",
      'type' => 'select',
	    'value' => gvfa("table_name", $source), 
      'error' => gvfa("table_name", $error),
      'change-function' => "getColumnsForTable('table_name', 'column_name')",
      'values' => schemaTables()
	  ],
    [
	    'label' => 'Column',
      'name' => "column_name",
      'type' => 'select',
	    'value' => gvfa("column_name", $source), 
      'error' => gvfa("column_name", $error),
      'values' => getColumns(gvfa("table_name", $source))
	  ],
    [
	    'label' => 'Label',
      'name' => "display_name",
      'type' => 'string',
	    'value' => gvfa("display_name", $source), 
      'error' => gvfa("display_name", $error),
	  ],
    [
	    'label' => 'Save Function',
      'name' => "storage_function",
      'type' => 'string',
      'width' => 500,
      'height' => 200,
	    'value' => gvfa("storage_function", $source), 
      'error' => gvfa("storage_function", $error),
	  ],
    [
	    'label' => 'View Function',
      'name' => "view_function",
      'type' => 'string',
      'width' => 500,
      'height' => 200,
	    'value' => gvfa("view_function", $source), 
      'error' => gvfa("view_function", $error),
	  ],
    [
	    'label' => 'created',
      'name' => "created",
      'type' => 'read_only',
	    'value' => gvfa("created", $source)
	  ]
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}


function editReport($error) {
  global $user;
  $table = "report";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save report";
  if($pk  == ""  && $_POST) {
 
    $submitLabel = "create report";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'created',
      'name' => 'created',
      'type' => 'read_only',
	    'value' => gvfa("created", $source), 
      'error' => gvfa('created', $error)
	  ],
    [
	    'label' => 'modified',
      'name' => 'modified',
      'type' => 'read_only',
	    'value' => gvfa("modified", $source), 
      'error' => gvfa('modified', $error)
	  ],
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'description',
      'name' => 'description',
      'width' => 400,
      'height' => 30,
	    'value' => gvfa("description", $source), 
      'error' => gvfa('description', $error)
	  ],
    [
	    'label' => 'role',
      'name' => 'role',
      'type' => 'select',
      'value' => gvfa("role", $source),
      'values'=> availableRoles()
	  ],
    //templateable, when set to true, makes it so this report is good enough (and secure enough) to be part of the starter-pack for new tenants
    [
	    'label' => 'templateable',
      'name' => 'templateable',
      'type' => 'bool',
      'value' => gvfa("templateable", $source)
	  ],
		[
	    'label' => 'form',
      'name' => 'form',
      'code_language' => 'json',
      'width' => 500,
      'height'=> 200,
	    'value' => gvfa("form", $source), 
      'error' => gvfa('form', $error),
      'frontend_validation' => "checkJsonSyntax('form')"
	  ],
    [
	    'label' => 'sql',
      'name' => 'sql',
      'code_language' => 'sql',
      'width' => 500,
      'height'=> 200,
	    'value' => gvfa("sql", $source), 
      'error' => gvfa('sql', $error),
      'frontend_validation' => "checkSqlSyntax('sql')"
	  ],
    [
	    'label' => 'output template',
      'name' => 'output_template',
      'code_language' => 'html',
      'width' => 500,
      'height'=> 200,
	    'value' => gvfa("output_template", $source), 
      'error' => gvfa('output_template', $error)
	  ]
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

//this is an unusual lister function in that it leans on another table for display names and even allows for record inserts from the list view
//the key to make this magic happen is include_for_insert and also a way to dynamically update the params for a JS autoUpdate() call
function configurationValues($user) {
  $table = "configuration_value";
  $sql = "SELECT  device_id,  co.option_number, name, value, default_value, configuration_option_id, configuration_value_id FROM configuration_option co LEFT JOIN configuration_value cv ON co.option_number=cv.option_number AND co.tenant_id=cv.tenant_id  WHERE co.tenant_id=<tenant_id/> AND (cv.device_id='" . intval($_GET["device_id"]) . "' OR cv.device_id IS NULL) ORDER BY option_number ASC";
  //echo $sql;
  $result = replaceTokensAndQuery($sql, $user);
  $out = "";
  $out .= "<div class='listtitle'>Your Device Configurations</div>\n";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a new " . $table  . "</div>\n";
  
  //$out .= "<hr style='width:100px;margin:0'/>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
    [
      'label' => 'option number',
      'name' => 'option_number' 
    ],
    [
      'label' => 'name',
      'name' => 'name' 
    ],
    [
      'label' => 'default value',
      'name' => 'default_value' 
    ],
    [
      'label' => 'value',
      'name' => 'value',
      'width' => 150,
      'changeable' => true, 
      'include_for_insert'=>'created:<now/>,option_number,device_id:' . intval($_GET["device_id"])
    ] 
    );
    $toolsTemplate = "<div class='listtools' style='border-color:<color/>'>";
    //$toolsTemplate .=  "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Configuration Value</a> ";
    //$toolsTemplate .= " | "; 
    $toolsTemplate .=   deleteLink($table, $table. "_id" ); 
    $toolsTemplate .= "</div>";
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      if($rows) {
        $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false, "");
      }
    }
    return $out;

}
  

function editDevice($error) {
  global $user;
  $table = "device";
  $tenantId = $user["tenant_id"];
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save device";
  if($pk  == ""  && $_POST) {
 
    $submitLabel = "create device";
    $source = $_POST;
  } else {
    $sql = "SELECT * FROM " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  if(!$pk){
    $pk = "NULL";
  }
  $formData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id",
      'type' => 'read_only',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
    [
	    'label' => 'color',
      'type' => 'color',
      'name' => 'color',
      'value' => gvfa("color", $source)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'description',
      'name' => 'description',
      'width' => 400,
      'height'=> 50,
	    'value' => gvfa("description", $source), 
      'error' => gvfa('description', $error)
	  ],
		[
	    'label' => 'thumbnail',
      'name' => 'thumbnail',
      'type' => 'file',
	    'value' => gvfa("thumbnail", $source), 
      'error' => gvfa('thumbnail', $error)
	  ],
    [
	    'label' => 'created',
      'name' => 'created',
      'type' => 'read_only',
	    'value' => gvfa("created", $source), 
      'error' => gvfa('created', $error)
	  ],
    [
	    'label' => 'device type',
      'name' => 'device_type_id',
      'type' => 'select',
	    'value' => gvfa("device_type_id", $source), 
      'error' => gvfa('device_type_id', $error),
      'values' => "SELECT device_type_id, name as 'text' FROM device_type WHERE tenant_id='" . $tenantId  . "' ORDER BY name ASC",
	  ],
  
    
    [
	    'label' => 'can move',
      'name' => 'can_move',
      'accent_color' => "purple",
      'type' => 'checkbox',
      'value' => gvfa("can_move", $source), 
	  ],
    [
	    'label' => 'location name',
      'name' => 'location_name',
      'width' => 200,
	    'value' => gvfa("location_name", $source), 
      'error' => gvfa('location_name', $error)
	  ],
    [
	    'label' => 'latitude',
      'name' => 'latitude',
      'type' => "number",
      'width' => 200,
	    'value' => gvfa("latitude", $source), 
      'error' => gvfa('latitude', $error)
	  ],
    [
	    'label' => 'longitude',
      'name' => 'longitude',
      'type' => "number",
      'width' => 200,
	    'value' => gvfa("longitude", $source), 
      'error' => gvfa('longitude', $error)
	  ],
    [
	    'label' => 'weather forecast type',
      'name' => 'weather_forecast_type',
      'type' => "number",
      'width' => 200,
	    'value' => gvfa("weather_forecast_type", $source), 
      'error' => gvfa('weather_forecast_type', $error)
	  ],



    
    [
	    'label' => 'ip address',
      'name' => 'ip_address',
      
      'width' => 200,
	    'value' => gvfa("ip_address", $source), 
      'error' => gvfa('ip_address', $error)
	  ],
    [
	    'label' => 'parsed data disposition',
      'name' => 'parsed_data_disposition',
      
      'width' => 400,
      'height' => 400,
	    'value' => gvfa("parsed_data_disposition", $source), 
      'error' => gvfa('parsed_data_disposition', $error)
	  ],
    [
	    'label' => 'manufacture id',
      'name' => 'manufacture_id',
      'type' => "int",
      'width' => 200,
	    'value' => gvfa("manufacture_id", $source), 
      'error' => gvfa('manufacture_id', $error)
	  ],
  
    [
	    'label' => 'sensors',
      'name' => 'sensor_id',
      'type' => 'many-to-many',
      'mapping_table' => 'device_sensor',
      'counting_column' => NULL,
	    'value' => gvfa("sensor_id", $source), 
      'error' => gvfa("sensor_id", $error),
      "item_tool" => 'genericManyToManyTool("device_sensor","{\"sensor_id\":" + this.value + ", \"device_id\":\"'  . gvfa("device_id", $_GET)  . '\"}", "[{\"name\":\"max_sensor_number\", \"label\":\"max sensor number\"}]")',
 
      'values' => "SELECT 
                      s.sensor_id, 
                      s.name AS 'text', 
                      MAX(CASE WHEN d.device_id = " . $pk . " AND d.tenant_id = " . $tenantId . " THEN 1 ELSE 0 END) AS has
                  FROM 
                      sensor s
                  LEFT JOIN 
                      device_sensor d 
                  ON 
                      s.sensor_id = d.sensor_id 
                      AND s.tenant_id = d.tenant_id
                  WHERE 
                      s.tenant_id = " . $tenantId . " 
                  GROUP BY 
                      s.sensor_id, s.name
                  ORDER BY 
                      s.name ASC;"
	  ] 
 
 
    );
  $form = genericForm($formData, $submitLabel);
  return $form;
}

function editManagementRule($error) {
  global $user;
  $table = "management_rule";
  $pk = gvfw($table . "_id");
  
  $submitLabel = "save management rule";
  if($pk  == "") {
    $submitLabel = "create management rule";
    $source = $_POST;
  } else {
    $sql = "SELECT * from " . $table . " WHERE " . $table . "_id=" . intval($pk) . " AND tenant_id=<tenant_id/>";
    $result = replaceTokensAndQuery($sql, $user);
    if($result) {
      $source = mysqli_fetch_array($result);
    }
  }
  $formData = array(
    [
	    'label' => '',
      'name' => $table . "_id",
      'type' => 'hidden',
	    'value' => gvfa($table . "_id", $source),
      'error' => gvfa($table . "_id", $error)
	  ],
		[
	    'label' => 'name',
      'name' => 'name',
      'width' => 400,
	    'value' => gvfa("name", $source), 
      'error' => gvfa('name', $error)
	  ],
		[
	    'label' => 'description',
      'name' => 'description',
      'width' => 400,
      'height'=> 50,
	    'value' => gvfa("description", $source), 
      'error' => gvfa('description', $error)
	  ],
    [
	    'label' => 'change to',
      'name' => 'result_value',
      'width' => 100,
      'type' => 'int',
	    'value' => gvfa("result_value", $source), 
      'error' => gvfa('result_value', $error)
	  ],
    [
	    'label' => 'time start',
      'name' => 'time_valid_start',
      'width' => 100,
      'type' => "time",
	    'value' => gvfa("time_valid_start", $source), 
      'error' => gvfa('time_valid_start', $error)
	  ],
    [
	    'label' => 'time end',
      'name' => 'time_valid_end',
      'width' => 100,
      'type' => "time",
	    'value' => gvfa("time_valid_end", $source), 
      'error' => gvfa('time_valid_end', $error)
	  ],
    [
	    'label' => 'conditions',
      'name' => 'conditions',
      'no_syntax_highlighting' => true,
      'width' => 400,
      'height'=> 200,
	    'value' => gvfa("conditions", $source), 
      'error' => gvfa('conditions', $error)
	  ],
    [
	    'label' => 'created',
      'name' => 'created',
      'type' => 'datetime',
      'value' => gvfa("created", $source)
    ],
    );
  $form = genericForm($formData, $submitLabel);
  $form .= managementRuleTools();
  return $form;
}

function managementRules($deviceId){
  global $user;
  $table = "management_rule";
  $out = "<div class='listheader'>Management Rules</div>";
  $out .= "<div class='listtools'><div class='basicbutton'><a href='?action=startcreate&table=" . $table  . "'>Create</a></div> a management rule</div>\n";
  $headerData = array(
    [
	    'label' => 'id',
      'name' => $table . "_id"
	  ],
		[
	    'label' => 'name',
      'name' => 'name'
	  ] ,
		[
	    'label' => 'created',
      'name' => 'created'
	  ] 
    );
 
  $sql = "SELECT * FROM " . $table . " WHERE tenant_id =<tenant_id/> ORDER BY created DESC";
  $toolsTemplate = "<a href='?table=" . $table . "&" . $table . "_id=<" . $table . "_id/>'>Edit Info</a> ";
  $toolsTemplate .= " | " . deleteLink($table, $table. "_id" ); 
  $result = replaceTokensAndQuery($sql, $user);
 
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", true, "");
    }
    
  }
  return $out;
}

function deviceFeatureLog($deviceFeatureId, $user){
  $headerData = array(
    [
	    'label' => 'recorded',
      'name' => "recorded"
	  ],
    [
      'label' => 'was',
      'name' => 'beginning_state' 
    ],
    [
      'label' => 'became',
      'name' => 'end_state' 
    ],
    [
      'label' => 'mechanism',
      'name' => 'mechanism' 
    ],
    [
      'label' => 'user',
      'name' => 'email' 
    ],
    [
      'label' => 'rule',
      'name' => 'rule_name' 
    ]
    );
  $tenantId = $user["tenant_id"];
  $deviceFeatureName = getDeviceFeature($deviceFeatureId, $tenantId)["name"];
  $sql = "SELECT recorded, beginning_state, end_state, mechanism, m.name AS rule_name , email, u.user_id  FROM device_feature_log f LEFT JOIN management_rule m ON m.management_rule_id=f.management_rule_id  AND m.tenant_id=f.tenant_id LEFT JOIN user u ON f.user_id = u.user_id WHERE f.tenant_id =<tenant_id/> AND device_feature_id=" . intval($deviceFeatureId) . " ORDER BY recorded DESC LIMIT 0,500";
  //die($sql);
  $result = replaceTokensAndQuery($sql, $user);
  $out = "<div class='listheader'>Device Feature Log: " . $deviceFeatureName . "</div>";
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out .= genericTable($rows, $headerData);
    }
    
  }
  return $out;
}

function getDeviceFeature($deviceFeatureId, $tenantId){
  return getGeneric("device_feature", $deviceFeatureId, ["tenant_id"=>$tenantId]);
}

function getGeneric($table, $pk, $user, $lookupColumn = null){
  global $conn;
  $pkName = $table . "_id";
  if(!$lookupColumn) {
    $lookupColumn = $pkName;
  }
  $sql = "SELECT * FROM " . $table . " WHERE " . $lookupColumn  . "='" . mysqli_real_escape_string($conn, $pk)  . "' AND tenant_id=<tenant_id/> ORDER BY " . $pkName . " DESC";
	//echo $sql;
	$result = replaceTokensAndQuery($sql, $user);
	//var_dump($result);
	if($result) {
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		return $row;
	}
}

function getDevice($deviceId){
  global $conn;
  $sql = "SELECT * FROM device WHERE device_id=" . intval($deviceId);
	$result = mysqli_query($conn, $sql);
	if($result) {
		$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    if(count($rows) > 0){
      return $rows[0];
    }
	}
}

function getDevices($tenantId, $allDeviceColumnMaps = true){
  global $conn;
  $sql = "SELECT * FROM device WHERE tenant_id=" . intval($tenantId) . " ORDER BY device_id";
	$result = mysqli_query($conn, $sql);
	if($result) {
		$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    foreach($rows as &$row) {
      $deviceId = $row["device_id"];
      $additionalWhere = "";
      if($allDeviceColumnMaps) {
        $additionalWhere = " AND include_in_graph = 1 ";
      }
      $sql = "SELECT * FROM device_column_map WHERE device_id=" . $deviceId . " " . $additionalWhere . " ORDER BY sort_order, display_name, column_name";
      $subResult = mysqli_query($conn, $sql);
      if($subResult) {
        $subRows = mysqli_fetch_all($subResult, MYSQLI_ASSOC);
        $row["device_column_maps"] = $subRows;
      }
    }
		return $rows;
	}
}

function getCurrentWeatherConditionId($tenant) {
  $weatherDescriptionKey = "weather_description" . $tenant["tenant_id"];
  $weatherDescription = readMemoryCache($weatherDescriptionKey, 10);
  if(!$weatherDescription) {
    $credential = getCredential($tenant, "openweather");
    if(!$credential) {
      return;
    }
    //var_dump($credential);
    $apiKey = $credential["password"];
    if(gvfa("latitude", $tenant)) {
      $weatherData = getWeatherDataByCoordinates($tenant["latitude"], $tenant["longitude"], $apiKey);
      //var_dump($weatherData);
      $weatherDescription = gvfa("description", gvfa(0, gvfa("weather", $weatherData)));
      writeMemoryCache($weatherDescriptionKey, $weatherDescription);
    }
    //a little hook here to do unrelated things on a regular basis, that is, every ten minutes
    doVariousThingsRegularly($tenant);
  }
  if($weatherDescription == "") {
    $weatherDescription = "none";
  }
  $weatherConditionId = weatherConditionIdLookup($weatherDescription, $tenant["tenant_id"]);
  return $weatherConditionId;
}

function processRawSolArkFile() {

    $sourceFile = "solarkdata.txt";
    $outputFile = "solarkdata_processed.txt";

    if (!file_exists($sourceFile)) {
        return false;
    }

    // ---- Byte readers ----
    $read_le16 = function($low, $high) {
        return hexdec($low) + (hexdec($high) << 8);
    };
    $read_be16 = function($high, $low) {
        return (hexdec($high) << 8) + hexdec($low);
    };

    $read_le16_signed = function($low, $high) {
        $val = hexdec($low) + (hexdec($high) << 8);
        return ($val >= 0x8000) ? $val - 0x10000 : $val;
    };
    $read_be16_signed = function($high, $low) {
        $val = (hexdec($high) << 8) + hexdec($low);
        return ($val >= 0x8000) ? $val - 0x10000 : $val;
    };

    // ---- CONFIG with multipliers and endianness ----

    $config = [

        // CHARACTERISTIC #2
        "char2" => [
            "start" => "Characteristic #2 10s_1 (1)",
            "end"   => "0x3ffbb61c",
            "lines" => [

                "0x3ffbb5fc" => [
                    [ 'key' => 'battery_percentage', 'offsets' => [4], 'type' => 'u8',  'multiplier' => 1 ],

                    [ 'key' => 'load_power',         'offsets' => [6,7],  'type' => 'u16', 'endian'=>'little', 'multiplier'=>1 ],
                    [ 'key' => 'solar_power1',       'offsets' => [8,9],  'type' => 'u16', 'endian'=>'little', 'multiplier'=>1 ],
                    [ 'key' => 'solar_power2',       'offsets' => [10,11],'type' => 'u16', 'endian'=>'little', 'multiplier'=>1 ],
                ],

                "0x3ffbb60c" => [
                    [ 'key' => 'battery_power', 'offsets' => [0,1], 'type'=>'s16', 'endian'=>'little', 'multiplier'=>1 ]
                ],
            ]
        ],

        // CHARACTERISTIC #7 � includes your battery voltage �100
        "char7" => [
            "start" => "Characteristic #7 30s_2 (2)",
            "end"   => "I (318800102)",
            "lines" => [
                "0x3ffbb5bc" => [
                    [
                        'key' => 'battery_voltage',
                        'offsets' => [6,7],
                        'type' => 'u16',
                        'endian' => 'little',   // or 'big' depending on what you observed
                        'multiplier' => 0.01    // <-- divide by 100 right here
                    ]
                ]
            ]
        ],
        
        
 
 


    ];

    // ---- Initialize results ----

    $results = [];
    foreach ($config as $characteristic) {
        foreach ($characteristic['lines'] as $addr => $fields) {
            foreach ($fields as $field) {
                $results[$field['key']] = null;
            }
        }
    }

    // ---- File parsing loop ----

    $fh = fopen($sourceFile, "r");
    if (!$fh) return false;

    $currentBlock = null;

    while (($line = fgets($fh)) !== false) {
        echo $line . "<br>";
        // Detect block start
        foreach ($config as $blockKey => $blockConf) {
            if (strpos($line, $blockConf['start']) !== false) {
                $currentBlock = $blockKey;
                continue 2;
            }
        }
        if ($currentBlock === null)
            continue;
        // Detect block end
        if (strpos($line, $config[$currentBlock]['end']) !== false) {
            $currentBlock = null;
            continue;
        }
        // Process matching lines
        foreach ($config[$currentBlock]['lines'] as $addr => $fields) {
            if (strpos($line, $addr) === false) continue;
            if (!preg_match_all('/\b[0-9a-fA-F]{2}\b/', $line, $m)) continue;
            $bytes = $m[0];
            foreach ($fields as $field) {

                $key   = $field['key'];
                $off   = $field['offsets'];
                $type  = $field['type'];
                $multi = $field['multiplier'] ?? 1;
                $end   = $field['endian'] ?? 'little';

                switch ($type) {
                    case 'u8':
                        $value = hexdec($bytes[$off[0]]);
                        break;

                    case 'u16':
                        if ($end === 'big') {
                            $value = $read_be16($bytes[$off[0]], $bytes[$off[1]]);
                        } else {
                            $value = $read_le16($bytes[$off[0]], $bytes[$off[1]]);
                        }
                        break;

                    case 's16':
                        if ($end === 'big') {
                            $value = $read_be16_signed($bytes[$off[0]], $bytes[$off[1]]);
                        } else {
                            $value = $read_le16_signed($bytes[$off[0]], $bytes[$off[1]]);
                        }
                        break;
                }

                // Apply multiplier
                echo  $key . "=" . $value . "<br>";
                if(!gvfa($key, $results)) {
                  $results[$key] = ($value) * $multi;
                }
                $results["inverter_vampire"]  = $results["solar_power2"] + $results["solar_power1"] - $results["load_power"] + $results["battery_power"];
            }
        }
    }
    fclose($fh);
    file_put_contents($outputFile, json_encode($results) . "\n", FILE_APPEND);
    unlink($sourceFile);
    return $results;
}



function saveSolarData($tenant, $gridPower, $batteryPercent,  $batteryPower, $loadPower, 
  $solarString1, $solarString2, $batteryVoltage, 
  $mysteryValue3,
  $mysteryValue1,
  $mysteryValue2,
  $changer1,
  $changer2,
  $changer3,
  $changer4,
  $changer5,
  $changer6,
  $changer7, 
  $dataSourceId = 1
) {
  global $conn, $timezone;
  $date = new DateTime("now", new DateTimeZone($timezone));
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  $nowTime = strtotime($formatedDateTime);
  $deviceDigest = getDigestBitmask($tenant); 
  $weatherConditionId = getCurrentWeatherConditionId($tenant);
  $loggingSql = "INSERT INTO inverter_log ( tenant_id, recorded, 
  solar_power, load_power, grid_power, battery_percentage, battery_power,
  battery_voltage,
  digest,
  mystery_value3,
  mystery_value1,
  mystery_value2,
  changer1,
  changer2,
  changer3,
  changer4,
  changer5,
  changer6,
  changer7,
  weather_condition_id,
  data_source_id
  ) VALUES (";
  $loggingSql .= $tenant["tenant_id"] . ",'" . $formatedDateTime . "'," .
   intval(intval($solarString1) + intval($solarString2)) . "," . 
   $loadPower. "," . 
   $gridPower . "," . 
   $batteryPercent . "," . 
   $batteryPower . "," .  
   nullifyOrNumber($batteryVoltage) . "," . 
   nullifyOrNumber($deviceDigest) . "," . 
   nullifyOrNumber($mysteryValue3) . "," .
   nullifyOrNumber($mysteryValue1) . "," .
   nullifyOrNumber($mysteryValue2) . "," .
   nullifyOrNumber($changer1) . "," .
   nullifyOrNumber($changer2) . "," .
   nullifyOrNumber($changer3) . "," .
   nullifyOrNumber($changer4) . "," .
   nullifyOrNumber($changer5) . "," .
   nullifyOrNumber($changer6) . "," .
   nullifyOrNumber($changer7) . "," .
   $weatherConditionId . "," .
   $dataSourceId  .
   ")";
   if(gvfw("solarkapitest")>9){
    echo "<HR><HR><P>" .$loggingSql;
   }
  $loggingResult = mysqli_query($conn, $loggingSql);
  $error = mysqli_error($conn);
  
  if($error && gvfw("solarkapitest")>9){
    echo $error;
  } 
}

function getAmeriGasFuelLevelsFromCloud($tenant) {
  //code migrated from the original Python found here:
  //https://github.com/skircr115/ha-amerigas
  global $timezone;
  $date = new DateTime("now", new DateTimeZone($timezone));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  $credential = getCredential($tenant, "amerigas");
  if(!$credential) {
    return;
  }
  $email = $credential["username"];
  $password = $credential["password"];
  $cookieFile = tempnam(sys_get_temp_dir(), 'amerigas_');

  $headers = [
      'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
      'Accept: application/json, text/javascript, */*; q=0.01',
      'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
      'X-Requested-With: XMLHttpRequest'
  ];
  $postData = http_build_query([
      'loginViewModel[EmailAddress]' => base64_encode($email),
      'loginViewModel[Password]' => base64_encode($password),
      'loginViewModel[SAPErrorMessage]' => ''
  ]);
  $ch = curl_init();
  curl_setopt_array($ch, [
      CURLOPT_URL            => 'https://www.myamerigas.com/Login/Login',
      CURLOPT_POST           => true,
      CURLOPT_POSTFIELDS     => $postData,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_COOKIEJAR      => $cookieFile,
      CURLOPT_COOKIEFILE     => $cookieFile,
      CURLOPT_HTTPHEADER     => $headers,
      CURLOPT_FOLLOWLOCATION => true,
  ]);
  $loginResponse = curl_exec($ch);
  if ($loginResponse === false) {
    return curl_error($ch);
 
  }
  $loginJson = json_decode($loginResponse, true);
  if (!$loginJson || empty($loginJson['success'])) {
    return "Login failed:\n".$loginResponse;
  }
  curl_setopt_array($ch, [
      CURLOPT_POST => false,
      CURLOPT_HTTPGET => true,
      CURLOPT_URL => 'https://www.myamerigas.com/Dashboard/Dashboard'
  ]);
  $dashboardHtml = curl_exec($ch);
  curl_close($ch);
  if (!preg_match(
      '/accountSummaryViewModel\s*=\s*({.*?});/s',
      $dashboardHtml,
      $matches
  )) {
      return "Could not locate accountSummaryViewModel";
  }
  $accountData = json_decode($matches[1], true);
  if (!$accountData) {
      die("Failed to decode account data");
  }
  if(gvfw("amerigasapitest")) {
    echo "Tank Level: ".$accountData['ForecastTankLevel']."%\n<br/>";
    echo "Tank Size: ".$accountData['TankSize']." gallons\n<br/>";
    echo "Days Remaining: ".$accountData['RunOutDays']."\n<br/>";
  }
  $deviceId = $credential["pseudo_device_id"];
  //since this data is not produced at a high rate, we just collect it on one of our devices, in this case the one specified as a pseudo_device_id with our amerigas credential.
  //my first thought was to use SQL such as this:
  //$sql = "UPDATE device_log SET energy_percentage=" . $accountData['ForecastTankLevel'] . " WHERE device_id=" . $deviceId . " AND device_log_id=(SELECT MAX(device_log_id) FROM device_log WHERE device_id=" . $deviceId . ")";
  //but then i opted to save the data sparsely only on the device_log record for that device closest in time, but after, the timestamp of the AmeriGas propane level record
  
  $myOrdersViewModel = gvfa("myOrdersViewModel", $accountData);
  $OneClickOrderViewModel = gvfa("OneClickOrderViewModel", $myOrdersViewModel);
  $lastDeliveryDate = gvfa('LastDeliveryDate', $OneClickOrderViewModel);
  $lastDeliveredGallons = gvfa('LastDeliveredGallons', $OneClickOrderViewModel);
  updateEnergyPercentage($deviceId, $accountData['TMReadDate'], $accountData['ForecastTankLevel'], $lastDeliveryDate, $lastDeliveredGallons);
  return $accountData;
}

function updateEnergyPercentage($deviceId, $readDate, $energyPercentage, $lastDeliveryDate, $lastDeliveryAmount) {
    // Convert ISO timestamp to MySQL format
    $mysqlDate = date('Y-m-d H:i:s', strtotime($readDate));
    $dateDeliveryTimeStamp = strtotime($lastDeliveryDate);
    $sql = "
        UPDATE device_log
        SET energy_percentage = " . $energyPercentage . ",
        reserved3 = " . intval($dateDeliveryTimeStamp) . ",
        reserved4 = " . floatval($lastDeliveryAmount) . "
        WHERE device_id = " . intval($deviceId)  . " 
          AND energy_percentage IS NULL
          AND recorded = (
              SELECT recorded
              FROM (
                  SELECT recorded
                  FROM device_log
                  WHERE device_id = " . intval($deviceId)  . " 
                    AND recorded > '" . $mysqlDate . "'
                  ORDER BY recorded ASC
                  LIMIT 1
              ) x
          )
    ";
    //echo $sql;
    replaceTokensAndQuery($sql, array());
}


//reads data from the cloud about our particular solar installation, which is great if you don't have a solark copilot
function getCurrentSolarDataFromCloud($tenant, $alwaysReturnData = false) {
  global $conn, $timezone;
  if (!$alwaysReturnData   && random_int(1, 10) !== 1) { //keeps it from happening multiple times
    if(!gvfw("solarkapitest") ){
      return;
    }
  }
  $baseUrl = "https://api.solarkcloud.com";
  $mostRecentInverterRecord = getMostRecentInverterRecord($tenant);
  $date = new DateTime("now", new DateTimeZone($timezone));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  $nowTime = strtotime($formatedDateTime);
  $minutesSinceLastRecord = 10000;
  if($mostRecentInverterRecord){
    $lastRecordTime = strtotime($mostRecentInverterRecord["recorded"]);
    $minutesSinceLastRecord = round(abs($nowTime - $lastRecordTime) / 60,2);
  }
  //i decoupled the API call to pv.inteless.com from the API call made by the ESP8266s so that they won't create a DoS attack on pv.inteless.com if i have a lot of devices.  we only hit it once every five minutes now
  //var_dump($mostRecentInverterRecord);
  //echo $minutesSinceLastRecord;
  
  if(gvfw("solarkapitest") || $minutesSinceLastRecord > 5  ) { //we don't need to get data from SolArk any more, but this is how you would
    $credential = getCredential($tenant, "solark");
    if(!$credential) {
      return;
    }
    //var_dump($credential);
    $username = $credential["username"];
    $password = $credential["password"];
    $plantId = $credential["instance_name"];

    // URL to retrieve token
  
    $url = $baseUrl . '/oauth/token';
    $headers = [
        'Content-Type: application/json;charset=UTF-8',
        'Origin: https://www.solarkcloud.com',
        'Referer: https://www.solarkcloud.com',
        'Accept: application/json',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36'
    ];
    $params = [
            'client_id' => 'csp-web',
            'grant_type' => 'password',
            'password' => $password,
            'username' => $username
 
    ];

    $ch = curl_init();
    // Set cURL options
    //echo $url . "<P>";
    //var_dump($params);
    //var_dump($headers);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // Set custom headers
                      

    $response = curl_exec($ch);
    if(gvfw("solarkapitest")){
      var_dump($response);
    } 
    if(curl_errno($ch)){
        echo 'Curl error: ' . curl_error($ch);
    }

    curl_close($ch);
    //echo $response;
    $bodyData = json_decode($response, true);
    $data = $bodyData["data"];
    $access_token = $data['access_token'];
 
    //echo $currentDateTime->format('Y-m-d h:i:s');
    $currentDate =  $date->format('Y-m-d');
    $actionUrl = $baseUrl . '/api/v1/plant/energy/' . $plantId  . '/day?date=' . $currentDate . "&id=" . $plantId . "&lan=en";
    $actionUrl = $baseUrl .'/api/v1/plant/energy/' . $plantId  . '/flow?date=' . $currentDate . "&id=" . $plantId . "&lan=en"; 
    $actionUrl = $baseUrl . '/api/v1/plant/energy/' . $plantId  . '/flow';
    $userParams =   [
            //'access_token' => $access_token,
            'date' => $currentDate,
            'id' => $plantId,
            'lan' => 'en'         
    ];

    $queryString = http_build_query($userParams);
    if(gvfw("solarkapitest")){
      echo "<HR>";
      echo $queryString;
      echo "<HR>";
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $actionUrl . "?" . $queryString);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
      "Authorization: Bearer " . $access_token,  //had been sending the token in the querystring, but that stopped working the morning of April 9, 2024
      "Accept: application/json",
      'Content-Type: application/json;charset=UTF-8',
      'Origin: https://www.solarkcloud.com',
      'Referer: https://www.solarkcloud.com',
      'Accept: application/json',
      "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36"
    ));
 
    $dataResponse = curl_exec($ch);
    curl_close($ch);
    if(gvfw("solarkapitest")){
      var_dump($dataResponse);
    } 
    $dataBody = json_decode($dataResponse, true);
    if(gvfw("solarkapitest")){
      echo "<p><font color=blue>";
      var_dump($dataBody);
      echo "<p></font>";
    }
    $data = $dataBody["data"];
    
    //also get the PAC in case we need it
    $actionUrl = $baseUrl . '/api/v1/plant/' . $plantId  . '/realtime?id=' . $plantId ;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $actionUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
      "Authorization: Bearer " . $access_token,  //had been sending the token in the querystring, but that stopped working the morning of April 9, 2024
      "Accept: application/json",
    ));

    $dataResponse = curl_exec($ch);
    curl_close($ch);
    $dataBodyRealtime = json_decode($dataResponse, true);
    $dataRealtime = gvfa("data", $dataBodyRealtime);
    /*
    echo "<p><font color=red>";
    var_dump($dataBodyRealtime);
    echo "<p></font>";
    echo "<p><font color=green>";
    var_dump($dataRealtime);
    echo "<p></font>";
    */
    //looks like the solark cloud is now returning plant data on auth as of Nov 14 2026
    if(gvfa("data", $dataBody) && !$dataRealtime) {
      $dataRealtime =  gvfa("data",$dataBody);
    }
    if($dataRealtime) {
      /*
      echo "<p><font color=orange>";
      var_dump($dataRealtime);
      echo "<p></font>";
      */
      $pac = gvfa("pac", $dataRealtime);
      $pvPower = $data["pvPower"];
      if($pvPower == 0) {
        $pvPower = $pac;
      }
      if(gvfw("solarkapitest")){
        echo "<p>\n<font color=purple>";
        var_dump($dataBodyRealtime);
        echo "<p></font>";
      }
      $batteryPower = $data["battPower"];
      if($data["toBat"] == true) {
        $batteryPower = -$batteryPower;
      }

      saveSolarData($tenant, $data["gridOrMeterPower"], $data["soc"],  $batteryPower, $data["loadOrEpsPower"] , 
        intval($pvPower)/2, intval($pvPower)/2, NULL, 
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        1 //tag the data from this with data_source_id of 1, which means API
      );
      $out = Array("tenant_id"=>$tenant["tenant_id"], "recorded" => $formatedDateTime, "solar_power" => $pvPower, "load_power" => $data["loadOrEpsPower"] ,
      "grid_power" =>  $data["gridOrMeterPower"], "battery_percentage" => $data["soc"], "battery_power" => $batteryPower); 
      //var_dump($out);
      return $out;
    } else {
       return false;
    }
  } else {
    return $mostRecentInverterRecord;

  }
}

function getMostRecentInverterRecord($tenant){
  global $conn;
  $sql = "SELECT w.name as weather, solar_power, load_power, grid_power, battery_percentage,  battery_power, battery_voltage, recorded, inverter_log_id FROM inverter_log i JOIN weather_condition w ON i.weather_condition_id=w.weather_condition_id AND w.tenant_id=i.tenant_id WHERE inverter_log_id = (SELECT MAX(inverter_log_id) FROM inverter_log WHERE tenant_id=<tenant_id/>) LIMIT 0,1";
  $result = replaceTokensAndQuery($sql, $tenant);
	if($result) {
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		return $row;
	}
}

function currentSensorData(){
  global $user;
  $out = "";
  $sql = "SELECT w.name as weather, solar_power, load_power, grid_power, battery_percentage,  battery_power, battery_voltage, recorded, inverter_log_id FROM inverter_log i JOIN weather_condition w ON i.weather_condition_id=w.weather_condition_id AND w.tenant_id=i.tenant_id WHERE inverter_log_id = (SELECT MAX(inverter_log_id) FROM inverter_log WHERE tenant_id=<tenant_id/>) ";
  $result = replaceTokensAndQuery($sql, $user);
  $out .= "<div class='listheader'>Inverter </div>";
  $energyInfo = array(
    [
	    'label' => 'solar power',
      'name' => 'solar_power'
	  ],
    [
      'label' => 'load power',
      'name' => 'load_power' 
    ],
    [
      'label' => 'grid power',
      'name' => 'grid_power' 
    ],
    [
      'label' => 'battery percentage',
      'name' => 'battery_percentage' 
    ],
    [
      'label' => 'battery power',
      'name' => 'battery_power' 
    ],
    [
      'label' => 'battery voltage',
      'name' => 'battery_voltage' 
    ],
    [
      'label' => 'weather',
      'name' => 'weather' 
    ],
    [
      'label' => 'recorded',
      'name' => 'recorded',
      'function' => 'timeAgo("<recorded/>")'
    ]
  );
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out.= genericTable($rows, $energyInfo, null, $sql, "inverter_log", "inverter_log_id", false, "");
    }
  }
  $sql = "SELECT
    device_log_id,
    d.last_poll,
      d.location_name,
      wd.temperature * 9 / 5 + 32 AS temperature,
      wd.pressure,
      wd.humidity,
      wd.gas_metric,
      wd.recorded,
      wd.device_log_id
    FROM
      device_log wd
    JOIN
      device d ON wd.device_id = d.device_id
    JOIN (
      SELECT
          device_id,
          MAX(device_log_id) AS max_log
      FROM
          device_log
      GROUP BY
          device_id
    ) latest ON wd.device_id = latest.device_id AND wd.device_log_id = latest.max_log
    WHERE d.tenant_id = <tenant_id/> AND location_name IS NOT NULL AND location_name <>  ''
    ORDER BY wd.device_log_id ASC
    ";
  $result = replaceTokensAndQuery($sql, $user);
  $out .= "<div class='listheader'>Weather </div>";

  $weatherInfo = array(
    [
	    'label' => 'location',
      'name' => 'location_name'
	  ],
    [
      'label' => 'temperature',
      'name' => 'temperature' 
    ],
    [
      'label' => 'pressure',
      'name' => 'pressure' 
    ],
    [
      'label' => 'humidity',
      'name' => 'humidity' 
    ],
    [
      'label' => 'gas metric',
      'name' => 'gas_metric' 
    ],
    [
      'label' => 'recorded',
      'name' => 'recorded',
       'function' => 'timeAgo("<recorded/>")'
    ],
    [
      'label' => 'last poll',
      'name' => 'last_poll',
       'function' => 'timeAgo("<last_poll/>")'
    ],
    );



  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    //var_dump($rows);
    if($rows) {
      $out.= genericTable($rows, $weatherInfo, null, $sql, "device_log", "device_log_id", false, "");
    }
  }
  return $out;
}

function managementRuleTools() {
  $out = "";
  $tables = array("inverter_log", "device_log", "device_weather_forecast_hour");
  //genericSelect($id, $name, $defaultValue, $data, $event = "", $handler= "")
  $out.="\n<br/><div class='unfoldingtool'>\n";
  $out.="<div class='unfoldingtoolline'><span>Create a lookup token in conditions:</span>";
  $out.= "<div class='unfoldingtoolline' ><span>" . genericSelect("tableNameForManagementRule", "tableNameForManagementRule", "", $tables,"onchange", "managementRuleTableChange()") . "</span></div>";
  $out .= "\n<div class='unfoldingtoolline' id='mr_column'></div>";
  $out .= "\n<div class='unfoldingtoolline' id='mr_aggregator'></div>";
  $out .= "\n<div class='unfoldingtoolline' id='mr_timespan'></div>";
  $out .= "\n<div class='unfoldingtoolline' id='mr_timeColumn'></div>";
  
  $out .= "\n<div class='unfoldingtoolline' id='mr_location'></div>";
  
  $out .= "\n<div class='unfoldingtoolline' id='mr_tag'></div>";
  ;
  $out .= "\n<div class='unfoldingtoolline' id='mr_button' style='display:none'><button onclick='managementConditionsAddTag()'>Insert Token</button></div>";
  $out .= "\n</div>\n";
  return $out;
}

function getWeatherDataByCoordinates($latitude, $longitude, $apiKey) {
  $baseUrl = "https://api.openweathermap.org/data/2.5/weather";
  $query = http_build_query([
      'lat' => $latitude,
      'lon' => $longitude,
      'appid' => $apiKey,
      'units' => 'metric' // Use 'imperial' for Fahrenheit
  ]);
  $url = "$baseUrl?$query";
  // Initialize a cURL session
  $ch = curl_init();
  // Set the URL and options
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  // Execute the cURL session
  $response = curl_exec($ch);
  // Check for errors
  if ($response === false) {
      $error = curl_error($ch);
      curl_close($ch);
      throw new Exception("cURL Error: $error");
  }
  // Close the cURL session
  curl_close($ch);
  // Decode the JSON response
  $weatherData = json_decode($response, true);
  // Check for JSON decode errors
  if (json_last_error() !== JSON_ERROR_NONE) {
      throw new Exception("JSON Decode Error: " . json_last_error_msg());
  }
  return $weatherData;
}

//https://open-meteo.com/en/docs //openmeteo
//https://api.open-meteo.com/v1/forecast?latitude=52.52&longitude=13.41&current=temperature_2m,wind_speed_10m&hourly=temperature_2m,relative_humidity_2m,wind_speed_10m
function getWeatherForecastByCoordinates($latitude, $longitude, $days=1) {
    $stringDataWeNeed = "shortwave_radiation, direct_radiation, diffuse_radiation, cloud_cover, temperature, precipitation_probability, precipitation";
    $fields = explode(",", $stringDataWeNeed);
    foreach($fields as &$field){
      $field = trim($field);
    }
    unset($field);
    $baseUrl = "https://api.open-meteo.com/v1/forecast";
    $query = http_build_query([
        'latitude' => $latitude,
        'longitude' => $longitude,
        'hourly' => implode(',', $fields),
        'forecast_days' => $days,
        'timezone' => 'auto'
    ]);
    $url = "$baseUrl?$query";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception("cURL Error: $error");
    }
    curl_close($ch);
    $weatherData = json_decode($response, true);
    //var_dump($weatherData);
    //die();
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("JSON Decode Error: " . json_last_error_msg());
    }
    $hourly = $weatherData['hourly'];
    $forecast = [];
    //rework the data into a series of associative arrays for easier handling:
    //var_dump($fields);
    foreach ($hourly['time'] as $i => $time) {
        $fieldItem = [
            'time' => $time,
        ];
        foreach($fields as $field){
          //echo $field . "\n";
          if(array_key_exists($field, $hourly)){
            //echo $field . "=" . $hourly[$field][$i] . " \n";
            $fieldItem[$field] = $hourly[$field][$i] ?? null;
          } else {
            //echo "\n----------------" . $field;
          }
        }
        $forecast[] = $fieldItem;
    }
    return $forecast;
}

function saveWeatherForecastsForDay($tenant){
  global $conn, $timezone;
  $tenantId = $tenant["tenant_id"];
  $date = new DateTime("now", new DateTimeZone($timezone));//set the $timezone global in config.php
  $formattedDateTime =  $date->format('Y-m-d') . " 00:00:00";
  $sql = "SELECT device_id, latitude, longitude, (SELECT count(*) FROM  device_weather_forecast_hour WHERE forecast_hour > '" . $formattedDateTime . "' AND tenant_id=" . intval($tenantId) . ") AS forecast_records FROM device WHERE weather_forecast_type > 0 AND tenant_id=" . intval($tenantId);
  $result = $conn->query($sql);
  $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
  foreach ($rows as $row) {
      $latitude = $row["latitude"];
      $longitude = $row["longitude"];
      $deviceId = $row["device_id"];
      $forecastRecords = $row["forecast_records"];
      if($latitude && $longitude  && $forecastRecords == 0) {
        $forecasts = getWeatherForecastByCoordinates($latitude, $longitude, 1);
        foreach($forecasts as $forecast){
          $sql = "INSERT INTO device_weather_forecast_hour(recorded, device_id, tenant_id, forecast_hour, forecast_solar_radiation, forecast_cloud_cover, forecast_precipitation_probability ) VALUES(
                '" . $formattedDateTime . "', " . $deviceId . "," . $tenantId . ",'" . $forecast["time"] . "',"  . $forecast["shortwave_radiation"] . "," .
                $forecast["cloud_cover"] . "," . $forecast["precipitation_probability"]  . ")";
          //echo $sql . "\n\n";
          $result = $conn->query($sql);
        }
      }
  }
}

function getHourlySolarProduction($day, $tenant){
  global $conn;
  $tenantId = $tenant["tenant_id"];
  $start = date('Y-m-d 00:00:00', strtotime($day));
  $end   = date('Y-m-d 00:00:00', strtotime($day . ' +1 day'));
  $sql = "
      SELECT recorded, solar_power
      FROM inverter_log
      WHERE recorded >= '" . $start . "'
        AND recorded <= '" . $end . "'
        AND tenant_id = " . $tenantId . " 
      ORDER BY recorded 
  ";
  $result = $conn->query($sql);
  $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
  $out = [];
  if (count($rows) < 2) {
      return $out;
  }
  for ($i = 0; $i < count($rows) - 1; $i++) {
      $t1 = strtotime($rows[$i]['recorded']);
      $t2 = strtotime($rows[$i + 1]['recorded']);
      $p1 = (float)$rows[$i]['solar_power'];
      $p2 = (float)$rows[$i + 1]['solar_power'];
      $currentStart = $t1;
      //a practical use of calculus:
      while ($currentStart < $t2) {
          $hourEnd = strtotime(date('Y-m-d H:00:00', $currentStart) . ' +1 hour');
          $segmentEnd = min($hourEnd, $t2);
          $fraction =  ($segmentEnd - $currentStart) /  ($t2 - $t1);
          // Linear interpolation for power at segment end.  
          $segmentP1 = $p1 +  (($currentStart - $t1) / ($t2 - $t1)) * ($p2 - $p1);
          $segmentP2 = $p1 +  (($segmentEnd - $t1) / ($t2 - $t1)) * ($p2 - $p1);
          $wh =  (($segmentP1 + $segmentP2) / 2) * (($segmentEnd - $currentStart) / 3600);
          $hourKey = date('Y-m-d H:00:00', $currentStart);
          if (!isset($out[$hourKey])) {
              $out[$hourKey] = 0;
          }
          $out[$hourKey] += $wh;
          $currentStart = $segmentEnd;
      }
  }
    return $out;
}

//this is important so that we can look at old forecasts and see what the actual energy values collected turned out to be
function updateForecastSolarRecordsWithPowerValues($tenant, $daysAgo = 2){
  global $conn, $timezone;
  $tenantId = $tenant["tenant_id"];
  $date = new DateTime("now", new DateTimeZone($timezone));//set the $timezone global in config.php
  $formattedDateTime =  $date->format('Y-m-d H:i:s');
  while($daysAgo > -1){
      $date = date('Y-m-d 00:00:00', strtotime($formattedDateTime . ' -' . $daysAgo . ' day'));
      $productionData = getHourlySolarProduction($date, $tenant);
      foreach($productionData as $hour=>$watthours){
        $sql = "UPDATE device_weather_forecast_hour SET actual_watthours_collected = " . $watthours . " WHERE actual_watthours_collected IS NULL AND tenant_id = " . $tenantId . " AND forecast_hour='" . $hour . "'";
        //echo $sql . "\n";
        $result = $conn->query($sql);
      }
      $daysAgo--;
  }
}

//we do not use this because it costs $$$ and we po
function getWeatherForecast($latitude, $longitude, $apiKey) {
  $baseUrl = "https://api.openweathermap.org/data/2.5/onecall";
  $query = http_build_query([
      'lat' => $latitude,
      'lon' => $longitude,
      'appid' => $apiKey,
      'units' => 'metric' // Use 'imperial' for Fahrenheit
  ]);
  $url = "$baseUrl?$query";
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  $response = curl_exec($ch);
  if ($response === false) {
      $error = curl_error($ch);
      curl_close($ch);
      throw new Exception("cURL Error: $error");
  }
  curl_close($ch);
  $weatherData = json_decode($response, true);
  if (json_last_error() !== JSON_ERROR_NONE) {
      throw new Exception("JSON Decode Error: " . json_last_error_msg());
  }
  return $weatherData;
}

function tenantListSql($user){
  if($user["role"] == "super") {
    $tenantListSql = "SELECT tenant_id, name as text FROM tenant ORDER BY name";
  } else {
    $tenantListSql = "SELECT t.tenant_id, name as text FROM tenant t JOIN tenant_user tu ON t.tenant_id=tu.tenant_id WHERE tu.user_id=" . intval($user["user_id"]) . " ORDER BY name";
  }
  return $tenantListSql;
}

function tablesThatRequireUser(){
  return ["device_feature"];
}

function tablesThatRequireModified(){
  return ["device_feature"];
}

//all the tables that implement templating
function templateableTables() {
  return ["feature_type", "device_type", "device_type_feature", "management_rule", "report", "weather_condition "];
}

//all the tables of this system
function schemaTables() {
  return ["code_template", "command", "command_type",  "command_log", "device", "sensor", "configuration_option", "device_column_map", "device_feature", "device_feature_log", "device_feature_management_rule", "device_log", "device_type", "device_type_feature", "feature_type", "inverter_log", "ir_pulse_sequence", "ir_target_type", "management_rule", "weather_condition", "device_weather_forecast_hour", "reboot_log", "report report_log", "tenant", "tenant_user", "user", "wifi_hotspot"];
 
}

function utilities($viewMode = "list") {
  Global $database, $user;
  Global $backupLocation;
  $utilitiesData = array(
    [
      'label' => 'Recent Visitor Log',
      'url' => '?table=utilities&action=recentvisitorlogs',
      'description' => "Beats having to use putty.",
      'action' => 'visitorLog(<device_id/>, <number/>, "<type_of_records/>")',
      'key' => 'recentvisitorlogs',
      'role' => "super",
      'skip_confirmation' => true,
      'form' => 
      [
        [
          'label' => 'Number of Records',
          'name' => 'number',
          'value' => gvfa("tenant_id", $_POST),
          'type' => 'select',
          'values' => [10, 20, 40, 60, 100, 200, 500, 1000, 2000, 5000, 10000]
        ],
        [
          'label' => 'Location',
          'name' => 'device_id',
          'value' => gvfa("device_id", $_POST),
          'type' => 'select',
          'values' => "SELECT name as text, device_id FROM device WHERE tenant_id=<tenant_id/>"
        ],
        [
          'label' => 'Type of records',
          'name' => 'type_of_records',
          'value' => gvfa("type_of_records", $_POST),
          'type' => 'select',
          'values' => ["all", "just microcontroller visits"]
        ]
      ]
    ]
    ,
    [
      'label' => 'Recent Error Log',
      'url' => '?table=utilities&action=recenterrorlogs',
      'description' => "Also beats having to use putty.",
      'action' => 'errorLog(<number/>)',
      'key' => 'recenterrorlogs',
      'role' => "super",
      'skip_confirmation' => true,
      'form' => 
      [
        [
          'label' => 'Number of Records',
          'name' => 'number',
          'value' => gvfa("tenant_id", $_POST),
          'type' => 'select',
          'values' => [10, 20, 40, 60, 100, 200, 500, 1000, 2000, 5000, 10000]
        ] 
      ]
    ],
    [
      'label' => 'Server Console',
      'url' => '?table=utilities&action=serverconsole&output_format=form&value=',
      'description' => "Just like an ssh connection, though perhaps with limitations.",
      'action' => 'serverConsole("<value/>", "<output_format/>")',
      'key' => 'serverconsole',
      'role' => "super",
      'start_in_action' => true,
      'skip_confirmation' => true
    ],
    [
      'label' => 'Get Invitation Link to Create User for Tenant',
      'url' => '?table=utilities&action=tenantlink',
      'description' => "Send this link to someone to get them to become a specific tenant's user.",
      'action' => 'generateCurrentUrl() . "?table=user&action=startcreate&encrypted_tenant_id=" . siteEncrypt(<tenant_id/>)',
      'key' => 'tenantlink',
      'role' => "admin",
      'skip_confirmation' => true,
      'form' => 
      [
        [
          'label' => 'Tenant',
          'name' => 'tenant_id',
          'value' => gvfa("tenant_id", $_POST),
          'type' => 'select',
          'values' => tenantListSql($user)
        ] 
      ]
    ]
    ,
    [
      'label' => 'Copy Tenant Table Data as Template Values',
      'url' => '?table=utilities&action=copytotenanttemplate',
      'description' => "Copies user data from select tables to the 'template' tenant. Used to save data from an especially well-curated tenant to templates for the initiation of new tenants.",
      'key' => 'copytotenanttemplate',
      'role' => "super",
      'action' => "copyTenantToTemplates(<tenant_id/>, '<table_name/>')",
      'skip_confirmation' => false,
      'form' => 
      [
        [
          'label' => 'Tenant to Get Data From',
          'name' => 'tenant_id',
          'value' => gvfa("tenant_id", $_POST),
          'type' => 'select',
          'values' => "SELECT tenant_id, name as text from tenant ORDER BY name"
        ],
        [
          'label' => 'Tables',
          'name' => 'table_name',
          'value' => gvfa("table_name", $_POST),
          'type' => 'multiselect',
          'values' => templateableTables()
        ]

      ]
    ]
    ,
    [
      'label' => 'Copy Template Table Data to Tenant',
      'url' => '?table=utilities&action=copyfromtenanttemplate',
      'description' => "Copies template data from select tables to a specific tenant.  Used as part of tenant setup or when rebuilding a tenant from scratch.",
      'key' => 'copyfromtenanttemplate',
      'role' => "admin",
      'action' => "copyTemplatesToTenant(<tenant_id/>, '<table_name/>')",
      'skip_confirmation' => false,
      'form' => 
      [
        [
          'label' => 'Tenant Data to Overwrite',
          'name' => 'tenant_id',
          'value' => gvfa("tenant_id", $_POST),
          'type' => 'select',
          'values' => tenantListSql($user)
        ],
        [
          'label' => 'Tables',
          'name' => 'table_name',
          'value' => gvfa("table_name", $_POST),
          'type' => 'multiselect',
          'values' => templateableTables()
        ]

      ]
    ]
    ,
    [
      'label' => 'Build Database Initialization Script',
      'url' => '?table=utilities&action=buildinitializationscript',
      'description' => "Using the present schema and template data, build an initial SQL install script.",
      'key' => 'buildinitializationscript',
      'role' => "super",
      'action' => "sqlInitializationScript()",
      'skip_confirmation' => false
    ]
    ,
    [
      'label' => 'Backup Database',
      'url' => '?table=utilities&action=backupdatabase',
      'description' => "Do a complete backup.",
      'key' => 'backupdatabase',
      'role' => "super",
      'action' => "backupDatabase()",
      'skip_confirmation' => false
    ]
    ,
    [
      'label' => 'Download Database',
      'url' => '?table=utilities&action=downloaddatabase',
      'description' => "Download the latest database backup.",
      'key' => 'downloaddatabase',
      'role' => "super",
      'path' => $backupLocation . "/" . $database . ".sql",
      'friendly_name' => $database . "_" . date('Y-m-d_His') . ".sql",
      'action' => "",
      'skip_confirmation' => false,
      'output_format' => 'download'
    ]    ,
    [
      'label' => 'Instant Command',
      'url' => '?table=utilities&action=instantcommand',
      'description' => "Run a command on a remote microcontroller. This is slow and has high-latency, but it is extremely powerful.",
      'key' => 'instantcommand',
      'role' => "super",
      'front_end_js'=>"instantCommandFrontend()",
      'action' => "instantCommand(<tenant_id/>, <user_id/>, <device_id/>)",
      'run_override' => "instantCommand()",

      
    ]   ,
    [
      'label' => 'Fast Command Console',
      'url' => 'socketconsole.php?command=set+fast+com+on',
      'description' => "Run an interactive shell on a remote microcontroller. Similar to a serial console in the Arduino IDE, but it operates across the internet.",
      'key' => 'socketconsole',
      'role' => "super"
 

      
    ]
  );

  $filteredData = array_filter($utilitiesData, function ($subData) use ($user) {
    return canUserDoThing($user, gvfa("role", $subData));
    //return doesUserHaveRole($tenant, gvfa("role", $subData));
  });
  //echo $viewMode;
  //var_dump($filteredData );
  if($viewMode == "data"){
    return $filteredData;
  }
  if($viewMode == "list"){
 
    $out = presentList($filteredData);
  } else if ($viewMode == "form") {

    die();
  }
  return $out;
}

//tables is a comma-delimited string
function copyTenantToTemplates($tenantId, $tablesString){
  global $conn;
  global $database;
  global $timezone;
  $date = new DateTime("now", new DateTimeZone($timezone));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  $tables = explode(",", $tablesString);
  foreach($tables as $currentTableName) {
    $currentTableName = trim($currentTableName);
    $columnSql = "
    SELECT GROUP_CONCAT(COLUMN_NAME) AS columns
    FROM INFORMATION_SCHEMA.COLUMNS
      WHERE table_schema='" . $database . "' AND table_name='" . $currentTableName . "' AND COLUMN_KEY != 'PRI' AND COLUMN_NAME != 'created' AND COLUMN_NAME != 'tenant_id'";
    //echo $columnSql . "<P>";
    $result = $conn->query($columnSql);
    $row = $result->fetch_assoc();
    $columnString = "`" . str_replace(",", "`,`", $row["columns"]) . "`";
    $deleteSql = "DELETE FROM " . $currentTableName . " WHERE tenant_id=0";
    if(strpos($columnString, "templateable") !== false){
      $deleteSql .= " AND templateable = 1 ";
    }
    $sql = "INSERT INTO " . $currentTableName . "(" . $columnString  . ",created,tenant_id)";
    $sql .= " SELECT " . $columnString . ",'" . $formatedDateTime . "', 0 FROM " . $currentTableName . " WHERE tenant_id=" . intval($tenantId);
    if(strpos($columnString, "templateable") !== false){
      $sql .= " AND templateable = 1 ";
    }
    //echo $sql;
    $result = $conn->query($deleteSql);
    $result = $conn->query($sql);
    $error = mysqli_error($conn);
  }
  if(!$error){
    return "Template for tables: " . $tablesString  . " updated.";
  } else {
    return $error;
  }
}

//tables is a comma-delimited string
function copyTemplatesToTenant($tenantId, $tablesString){
  Global $conn;
  Global $database;
  $date = new DateTime("now", new DateTimeZone('America/New_York'));//obviously, you would use your timezone, not necessarily mine
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
  $tables = explode(",", $tablesString);
  foreach($tables as $currentTableName) {
    $currentTableName = trim($currentTableName);
    $columnSql = "
    SELECT GROUP_CONCAT(COLUMN_NAME) AS columns
    FROM INFORMATION_SCHEMA.COLUMNS
      WHERE table_schema='" . $database . "' AND table_name='" . $currentTableName . "' AND COLUMN_KEY != 'PRI' AND COLUMN_NAME != 'created' AND COLUMN_NAME != 'tenant_id'";
 
    $result = $conn->query($columnSql);
    $row = $result->fetch_assoc();
    $columnString = "`" . str_replace(",", "`,`", $row["columns"]) . "`";
    $deleteSql = "DELETE FROM " . $currentTableName . " WHERE tenant_id=" . intval($tenantId);
    if(strpos($columnString, "templateable") !== false){
      $deleteSql .= " AND templateable = 1 ";
    }
    $sql = "INSERT INTO " . $currentTableName . "(" . $columnString  . ",created,tenant_id)";
    $sql .= " SELECT " . $columnString . ",'" . $formatedDateTime . "', " . intval($tenantId). " FROM " . $currentTableName . " WHERE tenant_id=0";
    if(strpos($columnString, "templateable") !== false){
      $sql .= " AND templateable = 1 ";
    }
    //echo $sql;
    $result = $conn->query($deleteSql);
    $result = $conn->query($sql);
    $error = mysqli_error($conn);
    if(!$error){
      return "Tenant tables: " . $tablesString  . " restored from template.";
    } else {
      return $error;
    }
  }
 
}

   

      
function serverConsole($value = "",  $format = "") {
  global $user;
  $submitLabel = "Execute";
  $result = $value;
  $errorContent = "";
  //var_dump($value);
  if($value != "") {
    //echo "<BR>value: " . $value;
    $resultArray = runBackendCommand($value);//
    $resultContent = $resultArray['stdout'];
    $errorContent = $resultArray['stderr'];
    if($format == "json") {
      die(json_encode($resultArray));
    }
    $result .=  "\n<BR>" . $resultContent . "\n<BR>";// . $errorContent ;
    //echo "<BR>result: " . $result;
  }
  $formData = array(
      [
	    'label' => 'Command',
      'name' => "value",
      'type' => 'text',
      'no_syntax_highlighting' => true,
      'value' => "",
	    'width' => 600,
      'height' => 50,
      'error' =>  $errorContent 
    ]

    );
  $form = genericForm($formData, $submitLabel, "Saving...", "interceptServerConsoleSubmit()");
  //$form .= "<div class='listtitle'>Results</div>";
  $form .= "<div>Directory: <span class='dirblurb' id='dirblurb'></span></div>";
  $form .= "<div  class='genericformerror' id='servererror'></div>";
  $form .= "<div class='serverconsole' id='serverconsole'>" . $result . "</div>";
  return $form;
}

function cancelInstantCommand($commandLogId, $formattedDateTime){
  global $conn;
  $sql = "UPDATE command_log SET result_recorded='" . $formattedDateTime . "', canceled=1 WHERE command_log_id=" . intval($commandLogId); 
  $result = mysqli_query($conn, $sql);
  return array("canceled"=>$formattedDateTime);
}

//runs a command instantly targeting a device
function instantCommand($tenantId, $userId, $deviceId = "") {
  global $conn, $timezone;
  $date = new DateTime("now", new DateTimeZone($timezone));
  $formatedDateTime =  $date->format('Y-m-d H:i:s');
 
  $commandText = gvfw("command_text");
  $commandData = gvfw("command_data");
  $commandAddress = gvfw("command_address");
  //echo $commandText;
  //echo "<br>";
  //echo gvfw("device_id");
  if($commandText != ""  && $deviceId != "") { //since this is also used to refresh, if we pass no command, then just return fresh data and skip this part
    $sql = "INSERT INTO command_log(command_text, command_data, command_address, recorded, device_id, tenant_id, user_id) VALUES('" . 
    mysqli_real_escape_string($conn, $commandText) . "','" . mysqli_real_escape_string($conn, $commandData)  .  "','" .  mysqli_real_escape_string($conn, $commandAddress)  .  "','" .  $formatedDateTime . "'," . intval($deviceId) . "," . $tenantId  ."," . $userId . ")";
    
    //die($sql);
    $result = $conn->query($sql);
    $commandLogId = mysqli_insert_id($conn);
 
    //write the command to a text file so inverter.php can find it and include it in the commands sent to the device
    //but we no longer do this
    //file_put_contents("instant_command_" . gvfw("device_id") . ".txt", $commandText . "\n" . $commandLogId);
  }
  $fields = "c.command_log_id, command_text, REPLACE(result_text, '\n', '<br/>') AS result_text, c.recorded, c.device_id, c.tenant_id, c.user_id, c.result_recorded, c.command_address, c.command_data, c.canceled, d.name AS device_name";
  if($deviceId){
    $sql = "SELECT " . $fields . " FROM command_log c JOIN device d ON c.device_id=d.device_id AND c.tenant_id=d.tenant_id WHERE c.device_id=" . intval($deviceId) . " AND c.tenant_id = " . intval($tenantId) . " ORDER BY c.recorded DESC";
  } else {
    $sql = "SELECT " . $fields . " FROM command_log c JOIN device d ON c.device_id=d.device_id AND c.tenant_id=d.tenant_id WHERE c.tenant_id = " . intval($tenantId) . " ORDER BY c.recorded DESC LIMIT 0, 20";
  }
  //die($sql);
  $result = $conn->query($sql);
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    if($rows) {
      echo json_encode($rows);
    }
  }
  die();

}

function visitorLog($deviceId, $number, $type) {
  $lines=array();
  $logFile = "/var/log/apache2/access.log";
  $grepPreFilter = "";
  $secondStageFile = $logFile;
  if($type == "just microcontroller visits") {
    $grepPreFilter =" grep -F '?k2=' " . $logFile . " | ";
    $secondStageFile = "";
  }
  if($deviceId){
    $strToExec = $grepPreFilter . "grep -E \"device_id=" . $deviceId . "\&|locationId=" .   $deviceId . "\" " . $secondStageFile . " | tail -n " . $number;
  } else {
    $strToExec = "cat " . $logFile . " | tail -n " . $number;
  }

  //echo $strToExec;
  
  $output = shell_exec($strToExec);
  return $output;

}


function errorLog($number) {
  $lines=array();
  $logFile = "/var/log/apache2/error.log";
  $strToExec = "cat " . $logFile . " | tail -n " . $number;
  $output = shell_exec($strToExec);
  return $output;

}


function sqlInitializationScript() {
  Global $username;
  Global $password;
  Global $database;
  Global $backupLocation;
  $backupPath = $backupLocation . "/";
  $strToExec = "./sql_backup.sh " . $username . " " . $password . " " . $database . " " . $backupPath .  " \"" . implode(' ', schemaTables())  . "\" \"" . implode(' ', templateableTables())  . "\"";
  //echo  $strToExec ;
  $output = shell_exec($strToExec);
  return $output;

}


function backupDatabase() {
  Global $username;
  Global $password;
  Global $database;
  Global $backupLocation;
  $backupLoc = $backupLocation . "/" . $database . ".sql";
  if (file_exists($backupLoc)) {
    unlink($backupLoc);
  }
  $strToExec = " ./full_sql_backup.sh  " .  $username . "  " . $password . " " . $database . " " . $backupLoc;
  $output = shell_exec($strToExec);
  $fileSize = filesize($backupLoc);
  return "The database <b>" . $database . "</b> was backed up.  It came to " . formatBytes($fileSize) . ".";
}

function getGraphColumns($tenantId, $deviceId = NULL) {
  $devices = getDevices($tenantId, false);
	$weatherColumns = [];
	foreach($devices as $device){
		if(array_key_exists("device_column_maps", $device) && ($deviceId == NULL || $deviceId == $device["device_id"])){
			foreach($device["device_column_maps"] as $map){
				$column = $map["column_name"];
				if (!in_array($column, $weatherColumns, true) && $map["include_in_graph"] == 1) {
					$weatherColumns[] = $column;
				}
			}
		}
		 
	}
  return $weatherColumns;
}
 
function weatherConditionIdLookup($name, $tenantId) {
  $table = "weather_condition";
  $id = getOrInsertNameRecord($table,  $tenantId, $table . "_id", "name", $name);
  return $id;
};

function getDigestBitmask($tenant) {
    global $conn;
    $tenantId = $tenant["tenant_id"];
    // Prepare and execute query
    $sql = "
        SELECT digest_bit_position 
        FROM device_feature 
        WHERE tenant_id = " . intval($tenantId) . " 
          AND value = 1 
          AND digest_bit_position IS NOT NULL
    ";
    $bitmask = 0;
    $result = mysqli_query($conn, $sql);
    if($result) {
      $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
      // Build 32-bit integer
      foreach ($rows as $row) {
        $bitPos = intval($row["digest_bit_position"]);
 
          if ($bitPos >= 0 && $bitPos < 32) {
              $bitmask |= (1 << $bitPos);
          }
      }
    }
    return $bitmask;
}

function getNumberAfterLastNewline($input, $returnFirstPart = false) {
    $lastNewlinePos = strrpos($input, "\n");
    // If no newline and returnFirstPart is requested
    if ($lastNewlinePos === false) {
        return $returnFirstPart ? $input : null;
    }
    if ($returnFirstPart) {
        return substr($input, 0, $lastNewlinePos);
    }
    $afterNewline = substr($input, $lastNewlinePos + 1);
    $afterNewline = trim($afterNewline);
    return is_numeric($afterNewline) ? $afterNewline + 0 : null;
}

function doVariousThingsRegularly($tenant) {
  //these should be commented out if you don't have my particular setup!:
  gatherAnyTractiveGpsData($tenant);
  getAmeriGasFuelLevelsFromCloud($tenant);
  saveWeatherForecastsForDay($tenant);
  updateForecastSolarRecordsWithPowerValues($tenant, 2);
}

function getCredential($tenant, $type) {
  $record = getGeneric("api_credential", $type, $tenant, "type");
  //var_dump($record);
  if($record && $record["enabled"]) {
    return $record;
  }
}

function showLatestMessages($tenantId) {
  global $conn;
  $table = "message";
  $sql = "SELECT message_id, recorded, content, lora_id, 
  IFNULL(u.full_name, d.name) as sent_from, received  FROM " . $table  . " m 
  LEFT JOIN device d ON m.device_id=d.device_id AND m.tenant_id=d.tenant_id 
  LEFT JOIN user u ON m.user_id=u.user_id
  WHERE m.tenant_id=" . intval($tenantId) . " ORDER BY recorded DESC LIMIT 0, 200 ";
  $result = mysqli_query($conn, $sql);
  $out = "";
  $toolsTemplate = "";
  $headerData = "";
  $headerData = array(
    [
      'label' => 'message id',
      'name' => 'message_id',
      'changeable' => false,
      'type' => 'int'
    ],
    [
      'label' => 'recorded',
      'name' => 'recorded',
      'changeable' => false,
      'type' => 'datetime'
    ],
    [
      'label' => 'content',
      'name' => 'content',
      'changeable' => false,
      'type' => 'string'
    ],
    [
      'label' => 'lora id',
      'name' => 'lora_id',
      'changeable' => false,
      'type' => 'int'
    ],
    [
      'label' => 'device or user',
      'name' => 'sent_from',
      'changeable' => false,
      'type' => 'string'
    ],
    [
      'label' => 'received',
      'name' => 'received',
      'changeable' => true,
      'type' => 'checkbox'
    ]
   );
  if($result) {
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $out .= genericTable($rows, $headerData, $toolsTemplate, $sql, $table, $table . "_id", false);
  }
  return $out;
}

function gatherAnyTractiveGpsData($tenant, $debug = false){
  //var_dump($tenant);
  global $conn, $timezone;
  $credential = getCredential($tenant, "tractive");
  if(!$credential) {
    return;
  }
  //var_dump($credential);
  //gus mueller, tractive API 
  $yourEmail = $credential["username"];
  $yourPassword = $credential["password"];
  $yourTrackerCode = $credential["instance_name"];
  $baseUrl = "https://graph.tractive.com/4";
  // URL to retrieve token
  $url = $baseUrl . "/auth/token";
  //google SSO would be like so, but google single sign in is a headache, so AVOID
  //$url = $baseUrl . "/auth/token/google";
  // Payload to POST

  // this:
  $data = [
      "platform_email" => $yourEmail,
      "platform_token" => $yourPassword,
      "grant_type" => "tractive"
  ];
  //not this, this would be for google SSO:
  /*
  $data = 
    [
      "auth_code"=> "4/0AVMBsJjosQ71dTZn-LdRDPBBNIfJN6hP1pZ9IS5I4BCC2qGw-B3Vd15Y1MWWujBC0xOjfg",
      "locale"=>"en_US",
      "all_terms_accepted"=> true
    ]
;
*/
  // Initialize cURL
  $ch = curl_init($url);
  $headers = [
    'Accept: application/json, text/plain, */*',
    'Content-Type: application/json;charset=UTF-8',
    'Origin: https://my.tractive.com',
    'Referer: https://my.tractive.com/',
    'Sec-CH-UA: "Not)A;Brand";v="8", "Chromium";v="138", "Google Chrome";v="138"',
    'Sec-CH-UA-Mobile: ?0',
    'Sec-CH-UA-Platform: "Windows"',
    'Sec-Fetch-Dest: empty',
    'Sec-Fetch-Mode: cors',
    'Sec-Fetch-Site: same-site',
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36',
    'X-Tractive-App: site.tractivegps',
    'X-Tractive-AppBuild: 1c46d9f2',
    'X-Tractive-AppVersion: 2025-08-12T11:12:32.025Z#1c46d9f2',
    'X-Tractive-Client: 5728aa1fc9077f7c32000186',
    'X-Tractive-User: unknown'
];
  // Set cURL options
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
  // Execute request
  $response = curl_exec($ch);
  // Check for errors
  if (curl_errno($ch)) {
      echo "cURL error: " . curl_error($ch);
      curl_close($ch);
      exit;
  } 
  // Close cURL
  curl_close($ch);
  // Decode JSON response
  $result = json_decode($response, true);
  // Check if decoding succeeded
  if ($result === null) {
      echo "Failed to decode JSON response";
      exit;
  }
  // FOR DEBUGGING! Print the access token
  if($debug) {
    echo "<br/>Access Token: " . $result['access_token'] . PHP_EOL;
    echo "<br/>Expires at: " . date('Y-m-d H:i:s', $result['expires_at']) . PHP_EOL;
    echo "<br/>User ID: " . $result['user_id'] . PHP_EOL;
    echo "<br/>Client ID: " . $result['client_id'] . PHP_EOL;
  }
    
  $dt = new DateTime('today', new DateTimeZone('UTC'));
  $utcMidnight = $dt->getTimestamp();
  if($debug) {
    echo "<br/>utcMidnight: " . $utcMidnight . "<br/>";
  }
  
  $timestamp = time();
  $timezoneOffset = 18000; //for east coast! //or not
  $timeFrom = intval($utcMidnight + $timezoneOffset);
  //$timeFrom = 1768280400;
  $url = $baseUrl . "/tracker/" . $yourTrackerCode . "/positions?time_from=" . $timeFrom . "&time_to=" . intval($timestamp + 210) . "&format=json_segments";
  //$url = "https://graph.tractive.com/4/tracker/MOOWPDZO/positions?time_from=1768280400&time_to=1768362058&format=json_segments";
  //$url = "https://graph.tractive.com/4/tracker/MOOWPDZO/positions?time_from=1768366800&time_to=1768362268&format=json_segments";
  if($debug) {
    echo  "<br/>URL: " . $url . "<br/>";
  }
  $headers = [
      "accept: application/json, text/plain, */*",
      "accept-encoding: gzip, deflate, br, zstd",
      "authorization: Bearer " . $result['access_token'],
      "origin: https://my.tractive.com",
      "referer: https://my.tractive.com/",
      "sec-ch-ua: \"Not)A;Brand\";v=\"8\", \"Chromium\";v=\"138\", \"Google Chrome\";v=\"138\"",
      "sec-ch-ua-mobile: ?0",
      "sec-ch-ua-platform: \"Windows\"",
      "sec-fetch-dest: empty",
      "sec-fetch-mode: cors",
      "sec-fetch-site: same-site",
      "user-agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36",
      "x-tractive-app: site.tractivegps",
      "x-tractive-appbuild: 1c46d9f2",
      "x-tractive-appversion: 2025-08-12T11:12:32.025Z#1c46d9f2",
      "x-tractive-client: " . $result['client_id'],
      "x-tractive-user: " . $result['user_id']  
  ];
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_ENCODING, ""); // allow gzip/br decoding
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
  $response = curl_exec($ch);
  if($debug) {
    echo $response;
  }
  $data = null;
  if (curl_errno($ch)) {
    echo "cURL error: " . curl_error($ch);
  } else {
    $data = json_decode($response, true);
  }
  $url = $baseUrl . "/device_hw_report/" . $yourTrackerCode;
  //echo $url . "<BR>";
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_ENCODING, ""); // allow gzip/br decoding
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
  $responseChannel = curl_exec($ch);
  //echo "-----";
  //var_dump($responseChannel);
  $data2 = null;
  if (curl_errno($ch)) {
    echo "cURL error: " . curl_error($ch);
  } else {
    $data2 = json_decode($responseChannel, true);
  }

  //var_dump($data2);
  curl_close($ch);
  //DEBUGGING Output raw response
  //echo $response;
  $deviceId = $credential["pseudo_device_id"];
  //what comes back from tractive is an array of objects, each of this form:
  //{time, latlong, alt, speed, pos_uncertainty, sensor_used}...
  //so we can just pump these into a device_log using a device_id for a new device
  if($data) {
    if(count($data) > 0  && isset($data[0])) {
      $data = $data[0];  //i know, stupid
      //var_dump($data);
      foreach($data as $datum){
        $rawSensorUsed= $datum["sensor_used"];
        $sensorUsed = 0;
        $batteryLevel = 0;
        $temperatureState = 0;
        $hwStatus = 0;
        if($data2){
          $batteryLevel = $data2["battery_level"];
          $temperatureState = intval($data2["temperature_state"]);
          $hwStatus = intval($data2["hw_status"]);
        }
        if($rawSensorUsed == "KNOWN_WIFI"){
          $sensorUsed = 1;
        } else if($rawSensorUsed == "PHONE"){
          $sensorUsed = 2;
        } else if($rawSensorUsed == "GPS"){
          $sensorUsed = 3;
        }
  
        $latlong = $datum["latlong"];
        $dt = new DateTime('@' . $datum["time"]); // '@' treats it as a Unix timestamp in UTC
        $dt->setTimezone(new DateTimeZone($timezone));
        $recorded = $dt->format('Y-m-d H:i:s');
        $sql = "
          INSERT INTO device_log (
              recorded, latitude, longitude, elevation, voltage, temperature, wind_speed, reserved1, reserved2, reserved3, reserved4, device_id
          )
          SELECT
            '"  . $recorded . "',
              " . $latlong[0] . ",
              " . $latlong[1] . ",
              " . $datum["alt"] . ",
              " . $batteryLevel  . ",
              " . $temperatureState  . ",
              " . floatval($datum["speed"]) . ",
              " . floatval($datum["speed"]) . ",
              " . $datum["pos_uncertainty"] . ",
              " . $sensorUsed . ",
              " . $hwStatus  . ",
              " . $deviceId . "
          WHERE NOT EXISTS (
              SELECT 1
              FROM device_log
              WHERE device_id = " . $deviceId . "
                AND recorded = '" . $recorded . "'
          )
        ";
        if($debug) {
          echo "<br/>" . $sql;
        }
        $result = mysqli_query($conn, $sql);
      }
    }
  }
}

//command functions ////////////////////
function getLatestCommandData($deviceId, $tenantId){
	global $conn;
	//old way, from before we had command_log:
	/*
	$possibleTemporaryCommandFileName = "instant_command_" . $deviceId . ".txt";
	if(file_exists($possibleTemporaryCommandFileName)){
    
		$temporaryComandText = file_get_contents($possibleTemporaryCommandFileName);
		$commandPart = getNumberAfterLastNewline($temporaryComandText, true);
		$commandLogId = getNumberAfterLastNewline($temporaryComandText, false);
		$commandArray = explode("|", $commandPart);
		$value = null;
		if(count($commandArray)>1) {
			$value = $commandArray[1];
		}
		unlink($possibleTemporaryCommandFileName);
		return array("command_id"=> -2 , "command" => str_replace("\n", "", $commandArray[0]), "value" => $value, "command_log_id" => $commandLogId);
	}
	*/
	$sql = "SELECT *
    FROM command_log
    WHERE tenant_id = " . intval($tenantId) . " 
      AND device_id = " . intval($deviceId) . "
      AND result_recorded IS NULL
      -- AND recorded >= NOW() - INTERVAL 6000 SECOND
    ORDER BY command_log_id ASC
    LIMIT 1;";
  $result = mysqli_query($conn, $sql);
  //echo $sql . "\n";
 
  //var_dump($result);
  if($result) {
    $row = mysqli_fetch_array($result);
    if($row) {
      //var_dump($row);
      return array("command_id"=> -2 , "command" => normalizeCommandText($row["command_text"], $tenantId), "value" => $row["command_data"], "command_log_id" => $row["command_log_id"]);
    }
	}
	$sql = "SELECT * FROM command c JOIN command_type t ON c.command_type_id=t.command_type_id AND c.tenant_id=t.tenant_id WHERE device_id=" . intval($deviceId) . " AND c.tenant_id=" . $tenantId . " AND done=0 ORDER BY command_id ASC LIMIT 0,1";
	$result = mysqli_query($conn, $sql);
	if($result) {
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		if($row){
			$table = $row["associated_table"];
			$pk = $row["command_value"];
			$name = $row["name"];
			$value = $row["command_value"];
			$commandId = $row["command_id"];
			$valueColumn = $row["value_column"];
			//my framework kinda depends on single-column pks having the name of the table with "_id" tacked on the end. if you're doing something different, you might have to store the name of your pk
			if($valueColumn && $table) {
				$sql = "SELECT * FROM " . $table . " WHERE tenant_id=" . $tenantId . " AND " . $table . "_id=" . $pk;
				//echo $sql;
				$subResult = mysqli_query($conn, $sql);
				if($subResult) {
					$subRow = mysqli_fetch_array($subResult, MYSQLI_ASSOC);
					if($subRow && array_key_exists($valueColumn, $subRow)){
						$value = $subRow[$valueColumn];
						$value = str_replace(" ", ",", $value); //kinda a hack -- should have it better end-to-end
					}
					return array("command_id"=> $commandId , "command" => $name, "value" => $value);
				}
			} else {
				return array("command_id"=> $commandId , "command" => $name, "value" => $value);
			}
		}
	}
}

function markCommandDone($commandId, $tenantId){ 
	Global $conn, $timezone;
	$date = new DateTime("now", new DateTimeZone($timezone));//set the $timezone global in config.php
	$formattedDateTime =  $date->format('Y-m-d H:i:s');
	$sql = "UPDATE command SET done = 1, performed = '" . $formattedDateTime . "' WHERE done=0 AND command_id=" . intval($commandId) . " AND tenant_id=" . $tenantId;
	$result = mysqli_query($conn, $sql);
}