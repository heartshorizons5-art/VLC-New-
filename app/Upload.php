<?php
final class Upload
{
    public static function image(array $file, string $folder='media'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed.');
        if (($file['size'] ?? 0) > 8*1024*1024) throw new RuntimeException('Image exceeds the 8 MB limit.');
        $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']);
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        if(!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG, WebP and GIF images are allowed.');
        $dir=ROOT_PATH.'/uploads/'.trim($folder,'/'); if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir)) throw new RuntimeException('Unable to create upload directory.');
        $base=pathinfo(clean_filename($file['name']??'image'),PATHINFO_FILENAME); $name=date('Ymd-His').'-'.bin2hex(random_bytes(4)).'-'.$base.'.'.$allowed[$mime];
        $dest=$dir.'/'.$name; if(!move_uploaded_file($file['tmp_name'],$dest)) throw new RuntimeException('Unable to save uploaded file.');
        return ['path'=>'uploads/'.trim($folder,'/').'/'.$name,'mime'=>$mime,'size'=>(int)$file['size'],'original_name'=>$file['name']??$name];
    }
}
