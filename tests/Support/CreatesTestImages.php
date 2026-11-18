<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

trait CreatesTestImages
{
    protected function fakeImage(string $name = 'image.png'): UploadedFile
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
        );

        $path = tempnam(sys_get_temp_dir(), 'balehong_img_');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }
}
