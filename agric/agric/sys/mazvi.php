<?php
$sammac  = (int)$db->scalar('SELECT COUNT(id) AS total FROM farmers');
$sammac1 = (int)$db->scalar('SELECT COUNT(id) AS total1 FROM agri_tips');
$sammac2 = (int)$db->scalar('SELECT COUNT(id) AS total2 FROM forecasting');
$sammac3 = (int)$db->scalar('SELECT COUNT(id) AS total3 FROM users');
