<?php
final class Upload
{
    public static function media(array $file, string $folder='media'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed.');
        }

        $maxSize = 100 * 1024 * 1024; // 100MB
        if (($file['size'] ?? 0) > $maxSize) {
            throw new RuntimeException('File exceeds the 100 MB limit.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowed = [
            'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','image/svg+xml'=>'svg',
            'video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov',
            'application/pdf'=>'pdf',
            'application/msword'=>'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx',
            'application/vnd.ms-excel'=>'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx',
            'application/vnd.ms-powerpoint'=>'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx',
            'text/plain'=>'txt','text/csv'=>'csv'
        ];

        if (!isset($allowed[$mime])) {
            throw new RuntimeException('This file type is not allowed.');
        }

        $dir = ROOT_PATH.'/uploads/'.trim($folder,'/');
        if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create upload directory.');
        }

        $base = pathinfo(clean_filename($file['name'] ?? 'file'), PATHINFO_FILENAME);
        $name = date('Ymd-His').'-'.bin2hex(random_bytes(4)).'-'.$base.'.'.$allowed[$mime];

        $dest = $dir.'/'.$name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException('Unable to save file.');
        }

        return [
            'path'=>'uploads/'.trim($folder,'/').'/'.$name,
            'mime'=>$mime,
            'size'=>(int)$file['size'],
            'original_name'=>$file['name'] ?? $name
        ];
    }

    // Keep old image uploads working
    public static function image(array $file, string $folder='media'): array
    {
        $result=self::media($file,$folder);
        if (strpos($result['mime'],'image/')!==0) {
            throw new RuntimeException('Only images allowed.');
        }
        return $result;
    }
}
