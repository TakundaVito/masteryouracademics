<?php
return ['origin'=>getenv('MYA_ORIGIN')?:'http://127.0.0.1:8282','temporary'=>getenv('MYA_PUBLIC')!=='true','setup_hash'=>getenv('MYA_SETUP_HASH')?:'disabled','rate_secret'=>getenv('MYA_RATE_SECRET')?:'local-development-only-change-before-launch'];
