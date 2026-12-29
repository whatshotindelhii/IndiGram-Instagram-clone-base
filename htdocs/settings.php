<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; require_login(); page_start('Settings');?>
<section class="feature-placeholder settings-list"><h1>Settings and privacy</h1><a href="edit-profile.php">Edit profile <span>›</span></a><a href="archive.php">View archive <span>›</span></a><a href="about-account.php">About this account <span>›</span></a><a href="logout.php">Log out <span>›</span></a></section><?php page_end();?>
