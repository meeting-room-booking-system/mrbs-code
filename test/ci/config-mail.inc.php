<?php
namespace MRBS;

// Configuration for the second test instance, which has booking emails turned on.  It is mounted
// over config.inc.php, with the usual Docker config mounted at /ci.
require '/ci/docker-config.inc.php';

$mail_settings['booker'] = true;
$mail_settings['admin_on_bookings'] = true;
$mail_settings['recipients'] = 'bookings@example.com';
