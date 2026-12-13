<?php
	//讀取資料庫設定（config.php 不進 Git，第一次使用請複製 config.example.php 並改名為 config.php）
	$config_file = __DIR__ . "/config.php";
	if (!file_exists($config_file)) {
		http_response_code(500);
		exit("找不到 config.php！請複製 config.example.php 並改名為 config.php，再填入資料庫連線資料。");
	}
	$config = require $config_file;

	//連線資料庫
	$db_link = @new mysqli($config['db_host'], $config['db_username'], $config['db_password'], $config['db_name']);
	//連線失敗就直接停止，避免後續程式接連出錯
	if ($db_link->connect_error) {
		http_response_code(500);
		exit("資料庫連結失敗！請確認 MySQL 是否已啟動，以及 config.php 的連線設定是否正確。");
	}
	//設定字元集與編碼
	$db_link->set_charset("utf8");
	unset($config);
?>