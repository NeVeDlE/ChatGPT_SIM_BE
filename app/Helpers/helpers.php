<?php


use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;

if (!function_exists('executionTime')) {
    function executionTime(): void
    {
        ini_set('max_execution_time', 120000);
        ini_set('post_max_size', 120000);
        ini_set('upload_max_filesize', 100000);
    }
}



if (!function_exists('convertPersian')) {
    function convertPersian($attribute): string
    {
        return strtr($attribute, array('+' => '00', ' ' => '', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'));
    }
}
if (!function_exists('attachMedia')) {
    /**
     * @throws FileCannotBeAdded
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     */
    function attachMedia(HasMedia $model, $file, string $collection, bool $isSingleFile = true): void
    {
        if ($isSingleFile) {
            $model->clearMediaCollection($collection);
        }

        if (is_string($file)) {
            $model->addMediaFromUrl($file)->toMediaCollection($collection);
        }

        if ($file instanceof UploadedFile) {
            $model->addMedia($file)->toMediaCollection($collection);
        }
    }
}
if (!function_exists('getMediaUrl')) {
    function getMediaUrl(HasMedia $model, string $collection, ?string $conversion = null): ?string
    {
        return $model->getFirstMediaUrl($collection, $conversion) ?: null;
    }
}
if (!function_exists('deleteMedia')) {
    function deleteMedia(int $id): bool
    {
        $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($id);

        if (!$media) {
            return false;
        }

        $media->delete();
        return true;
    }
}
