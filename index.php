<?php
declare(strict_types=1);
try{require __DIR__.'/_app/bootstrap.php';}catch(Throwable $e){error_log('MYA database initialisation: '.$e->getMessage());http_response_code(503);header('Cache-Control: no-store');if(str_starts_with($_SERVER['REQUEST_URI']??'','/api/')){header('Content-Type: application/json');echo json_encode(['error'=>'Application storage is temporarily unavailable. Your form entries have been kept. Please retry shortly.']);}else{header('Content-Type: text/plain;charset=utf-8');echo 'The website is temporarily unavailable. Please try again shortly.';}exit;}
require __DIR__.'/_app/public.php';
require __DIR__.'/_app/admin.php';
require __DIR__.'/_app/paynow.php';
require __DIR__.'/_app/api.php';
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)?:'/');
if(strlen($path)>1&&str_ends_with($path,'/')){header('Location: '.rtrim($path,'/'),true,301);exit;}
if(str_starts_with($path,'/_app')||str_contains($path,'..')){http_response_code(403);exit;}
if(str_starts_with($path,'/api/'))api($path);
if(preg_match('~^/media/([a-f0-9]{32})$~',$path,$m)){$r=one('SELECT * FROM media WHERE id=?',[$m[1]]);if(!$r||($r['status']!=='Published'&&!staff())){http_response_code(404);exit;}$file=$private.'/media/'.$r['filename'];if(!is_file($file)){http_response_code(404);exit;}header('Content-Type: '.$r['mime']);header('Cache-Control: public,max-age=86400');readfile($file);exit;}
if($path==='/robots.txt'){header('Content-Type: text/plain');echo "User-agent: *\n".($config['temporary']?"Disallow: /\n":"Allow: /\nDisallow: /staff\nDisallow: /api/\nDisallow: /_app/\n")."Sitemap: ".$origin."/sitemap.xml\n";exit;}
if($path==='/sitemap.xml'){header('Content-Type: application/xml;charset=utf-8');echo '<?xml version="1.0" encoding="UTF-8"?>' . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';if(!$config['temporary']){foreach(['','/courses','/about','/contact','/gallery','/campus-life','/updates','/reviews','/privacy','/admissions','/parents','/faqs','/downloads','/photo-credits',...array_map(fn($c)=>'/courses/'.$c['slug'],$data['courses'])] as $url)echo '<url><loc>'.e($origin.$url.($url===''?'/':'')).'</loc><lastmod>'.e(seo_modified($url)).'</lastmod></url>';foreach(published_posts() as $p)echo '<url><loc>'.e($origin.'/updates/'.$p['slug']).'</loc><lastmod>'.e(substr($p['updated_at'],0,10)).'</lastmod></url>';}echo '</urlset>';exit;}
if($path==='/staff/login')auth_page();if($path==='/staff/setup')auth_page(true);if($path==='/staff')admin_page();
if($path==='/'){require __DIR__.'/home.php';exit;}
$key=trim($path,'/')?:'home';$post=null;if(str_starts_with($path,'/updates/'))$post=one("SELECT * FROM posts WHERE slug=? AND status='Published'",[substr($path,9)]);
$metadata=json_decode(file_get_contents(__DIR__.'/_app/metadata.json'),true,512,JSON_THROW_ON_ERROR);
$exists=isset($metadata[$key])||$path==='/updates'||$post;
if(!$exists){http_response_code(404);document_start('Page not found | MYA','','',true);public_header();echo '<main id="main"><div class="content narrow"><h1>Let’s get you back on course.</h1><p>The page you requested could not be found.</p><a class="button" href="/courses">Explore courses</a></div></main>';public_footer();exit;}
$title=$key==='home'?setting('seoTitle'):($post?$post['title'].' | MYA':($path==='/updates'?'News, Announcements & Events | MYA':$metadata[$key]['title']));
$description=$key==='home'?setting('seoDescription'):($post?$post['summary']:($metadata[$key]['description']??'Explore news, announcements and events at Master Your Academics Online School in Harare.'));
document_start($title,$description,$path,in_array($path,['/apply','/payments'],true));public_header();echo '<main id="main">';
if($path==='/updates')updates_page();elseif($post){page_head('News & events',$post['title'],$post['summary']);echo '<article class="content narrow"><p class="article-byline">Master Your Academics Online School · Updated '.e(substr($post['updated_at'],0,10)).'</p>';if($post['type']==='Event'&&$post['event_date'])echo '<p><strong>When:</strong> '.e(date('j F Y, H:i',strtotime($post['event_date']))).' CAT</p>';foreach(preg_split('/\R\s*\R/',$post['body']) as $paragraph)echo '<p>'.nl2br(e($paragraph)).'</p>';echo '<div class="actions"><a class="button" href="/apply">Apply online</a><a class="text-link" href="/courses">Explore practical courses</a><a class="text-link" href="/updates">All updates</a></div></article>';echo '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'Article','headline'=>$post['title'],'datePublished'=>$post['created_at'],'dateModified'=>$post['updated_at'],'author'=>['@type'=>'Organization','name'=>'Master Your Academics Online School'],'mainEntityOfPage'=>$origin.$path],JSON_HEX_TAG|JSON_UNESCAPED_SLASHES).'</script>';}
elseif($path==='/reviews')review_page();elseif($path==='/payments')payment_page();else render_template($key);
echo '</main>';public_footer();
