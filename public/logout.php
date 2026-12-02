<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { redirect('/'); }
if (!csrf_valid()) { redirect('/'); }      // чужой сайт не сможет «разлогинить» пользователя
logout_user();
session_boot();
flash('info', 'Вы вышли из аккаунта.');
redirect('/');
