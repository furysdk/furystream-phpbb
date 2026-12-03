<?php
// Run: php examples/embed.php
// Shows what the extension outputs, without needing a forum.
require __DIR__ . '/../util/embed.php';

use furystream\video\util\embed;

echo "BBCode a member types:\n  " . embed::bbcode('abcDEF123456') . "\n\n";
echo "HTML the forum shows:\n  " . embed::iframe('abcDEF123456') . "\n\n";
echo "Same text through the reference renderer:\n  " . embed::render_bbcode("Look at this:\n[fury]abcDEF123456[/fury]") . "\n";
