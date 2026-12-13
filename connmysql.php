<?php
	//資料庫主機設定
	$db_host = "localhost";
	$db_username = "root";
	$db_password = "1234";
	$db_name = "library";
	//連線資料庫
	$db_link = @new mysqli($db_host, $db_username, $db_password, $db_name);
	//錯誤處理
	//連線失敗就直接停止，避免後續程式接連出錯
	if ($db_link->connect_error) {
		http_response_code(500);
		exit("資料庫連結失敗！請確認 MySQL 是否已啟動，以及 connmysql.php 的連線設定是否正確。");
	}
	//設定字元集與編碼
	$db_link->set_charset("utf8");
?>