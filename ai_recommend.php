<?php
require __DIR__.'/config.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['error'=>'Metode tidak diizinkan.']);exit;}
if(!hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF_TOKEN']??'')){http_response_code(419);echo json_encode(['error'=>'Sesi kedaluwarsa. Muat ulang halaman.']);exit;}
$input=json_decode(file_get_contents('php://input'),true)??[];$prompt=trim((string)($input['prompt']??''));
if($prompt===''){http_response_code(422);echo json_encode(['error'=>'Ceritakan dulu pengalaman yang kamu cari.']);exit;}
try{$items=story_repository()->allApproved();}catch(Throwable $e){http_response_code(500);echo json_encode(['error'=>'Arsip belum dapat diakses.']);exit;}
if(!$items){echo json_encode(['message'=>'Belum ada arsip cerita yang dapat direkomendasikan. Admin perlu menambahkan cerita terlebih dahulu.','stories'=>[]]);exit;}
$apiKey=getenv('OPENAI_API_KEY');

if(!$apiKey){
  $q=mb_strtolower($prompt);
  $syn=[
    ['makanan','makan','masakan','kuliner','jajan','nasi','tipat','sate','lawar','hidangan','santok'],
    ['tari','tarian','seni','musik','gamelan','pertunjukan','joged','kesenian','bumbung'],
    ['kerajinan','kriya','ukir','tenun','gerabah','anyam','banyuning'],
    ['tradisi','upacara','adat','ritual','piodalan','melasti','pura'],
    ['permainan','main','anak','dolanan'],
    ['cerita','legenda','dongeng','mitos','sejarah','asal','rakyat'],
    ['subak','pertanian','sawah','pengetahuan','lokal','relief'],
  ];
  $words=preg_split('/[^\p{L}\p{N}]+/u',$q,-1,PREG_SPLIT_NO_EMPTY);
  $terms=$words;
  foreach($syn as $group){
    if(array_intersect($words,$group)) $terms=array_merge($terms,$group);
  }
  $terms=array_unique($terms);

  $scored=[];
  foreach($items as $s){
    $title=mb_strtolower($s['judul'].' '.$s['kategori'].' '.($s['daerah']??''));
    $text=mb_strtolower(strip_tags($s['isi']));
    $score=0;
    foreach($terms as $t){
      if(mb_strlen($t)<3) continue;
      if(mb_strpos($title,$t)!==false) $score+=3;
      if(mb_strpos($text,$t)!==false) $score+=1;
    }
    if($score>0) $scored[]=['score'=>$score,'story'=>$s];
  }
  usort($scored,fn($a,$b)=>$b['score']<=>$a['score']);
  $picked=array_map(fn($x)=>$x['story'],array_slice($scored,0,3));

  if(!$picked){
    echo json_encode(['message'=>'Belum ada cerita di arsip yang cocok dengan "'.$prompt.'". Coba kata kunci lain, misalnya tari, pura, atau kuliner.','stories'=>[],'mode'=>'archive'],JSON_UNESCAPED_UNICODE);
    exit;
  }
  echo json_encode(['message'=>'Berikut cerita dari arsip yang paling cocok dengan pencarianmu.','stories'=>array_values($picked),'mode'=>'archive'],JSON_UNESCAPED_UNICODE);
  exit;
}

// ---------------------------------------------------------------
// Mode AI: dipakai saat OPENAI_API_KEY tersedia (tidak diubah).
// ---------------------------------------------------------------
$catalog=array_map(fn($s)=>['id'=>(int)$s['id'],'judul'=>$s['judul'],'kategori'=>$s['kategori'],'daerah'=>$s['daerah'],'alamat'=>$s['alamat'],'ringkasan'=>mb_strimwidth(strip_tags($s['isi']),0,350,'…')],$items);
$payload=['model'=>'gpt-4.1-mini','input'=>[['role'=>'system','content'=>'Kamu adalah pemandu wisata budaya Buleleng. Rekomendasikan HANYA item dari katalog JSON. Jangan mengarang lokasi, aktivitas, jam buka, harga, atau fakta. Pilih maksimal 3 ID yang paling cocok dengan permintaan. Balas JSON valid dengan keys: intro (string), ids (array integer), reason (string). Jika tidak cocok, jelaskan dengan jujur.'],['role'=>'user','content'=>'Preferensi pengunjung: '.$prompt.'\nKatalog arsip: '.json_encode($catalog,JSON_UNESCAPED_UNICODE)]]];
$ch=curl_init('https://api.openai.com/v1/responses');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$apiKey],CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_TIMEOUT=>25]);$raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
if(!$raw||$status<200||$status>=300){http_response_code(502);echo json_encode(['error'=>'Layanan AI belum merespons. Coba beberapa saat lagi.']);exit;}
$data=json_decode($raw,true);$text='';foreach(($data['output']??[]) as $out){foreach(($out['content']??[]) as $c){if(($c['type']??'')==='output_text')$text.=$c['text']??'';}}
$parsed=json_decode($text,true);if(!is_array($parsed)){http_response_code(502);echo json_encode(['error'=>'AI mengirim format yang belum dapat dibaca.']);exit;}
$ids=array_slice(array_map('intval',$parsed['ids']??[]),0,3);$selected=array_values(array_filter($items,fn($s)=>in_array((int)$s['id'],$ids,true)));
echo json_encode(['message'=>$parsed['intro']??'Ini rekomendasi yang cocok dari arsip JejakWarisan.','reason'=>$parsed['reason']??'','stories'=>$selected,'mode'=>'ai'],JSON_UNESCAPED_UNICODE);
