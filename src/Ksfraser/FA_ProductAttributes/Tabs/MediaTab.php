<?php

namespace Ksfraser\FA_ProductAttributes\Tabs;

use FrontAccounting\ProductAttributes\Plugin\AbstractTab;
use Ksfraser\FA_ProductAttributes\Dao\ProductMediaDao;

class MediaTab extends AbstractTab
{
    /** @var ProductMediaDao */
    private $dao;

    public function __construct(ProductMediaDao $dao)
    {
        $this->dao = $dao;
    }

    public function getName(): string
    {
        return 'product_media';
    }

    public function getTabKey(): string
    {
        return 'product_media';
    }

    public function getTabLabel(): string
    {
        return _('Media');
    }

    public function renderTabContent(string $stockId): void
    {
        $this->handlePostActions($stockId);

        $mediaItems = ($stockId !== '') ? $this->dao->getProductMedia($stockId) : [];
        $imageDir = company_path() . '/images';

        echo '<fieldset><legend>' . _('Primary Image') . '</legend>';
        $primaryFile = $this->findPrimaryImage($stockId);
        if ($primaryFile) {
            $url = $this->getImageUrl($primaryFile);
            echo '<p><img src="' . $url . '" style="max-width:200px;max-height:200px;border:1px solid #ccc"></p>';
            echo '<p><small>' . htmlspecialchars(basename($primaryFile)) . '</small></p>';
        } else {
            echo '<p>' . _('No primary image set.') . '</p>';
        }
        echo '</fieldset>';

        echo '<fieldset><legend>' . _('Additional Images & Media') . '</legend>';
        if (empty($mediaItems)) {
            echo '<p>' . _('No additional images or media uploaded yet.') . '</p>';
        } else {
            echo '<table class="tablestyle2">';
            echo '<tr><th>' . _('Preview') . '</th><th>' . _('Type') . '</th>'
                . '<th>' . _('Alt Text') . '</th><th>' . _('Order') . '</th><th></th></tr>';
            foreach ($mediaItems as $item) {
                $id   = (int)($item['id'] ?? 0);
                $url  = (string)($item['url'] ?? '');
                $type = htmlspecialchars((string)($item['media_type'] ?? 'image'));
                $alt  = htmlspecialchars((string)($item['alt_text'] ?? ''));
                $sort = (int)($item['sort_order'] ?? 0);
                $isPrimary = (int)($item['is_primary'] ?? 0);

                echo '<tr>';
                if ($type === 'image') {
                    $imgUrl = $this->resolveMediaUrl($url, $imageDir);
                    echo '<td><img src="' . $imgUrl . '" style="max-width:80px;max-height:80px;border:1px solid #ccc"></td>';
                } else {
                    echo '<td><small>' . htmlspecialchars($url) . '</small></td>';
                }
                $typeLabel = $isPrimary ? $type . ' ★' : $type;
                echo '<td>' . $typeLabel . '</td>';
                echo '<td>' . $alt . '</td>';
                echo '<td>' . $sort . '</td>';
                echo '<td><button type="submit" name="pa_media_delete" value="' . $id . '" '
                    . 'style="color:red" formnovalidate '
                    . 'onclick="return confirm(\'' . _('Delete this media item and its file?') . '\')">'
                    . _('Delete') . '</button></td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</fieldset>';

        global $SysPrefs;
        $maxUploadSize = isset($SysPrefs->max_image_size) ? (int)$SysPrefs->max_image_size : 500000;

        echo '<fieldset><legend>' . _('Upload Media') . '</legend>';
        // Issue #11: the host item page renders every tab inside a single,
        // urlencoded start_form() (no CSRF token in FA). A nested multipart
        // <form> is therefore flattened away by the HTML parser, so we ensure
        // the host form posts multipart and keep tab selection on this tab.
        // Do not emit name="stock_id" here: FA's items.php owns that field and
        // a duplicate can make product selection "stick" to the wrong SKU.
        echo '<table class="tablestyle_noborder">';
        echo '<tr><td>' . _('File') . '</td>';
        echo '<td><input type="file" name="media_file" id="pa_media_file" '
            . 'accept="image/jpeg,image/png,image/gif,video/mp4,video/webm,video/quicktime"></td></tr>';
        echo '<tr><td>' . _('Alt Text / Description') . '</td>';
        echo '<td><input type="text" name="alt_text" id="pa_media_alt" maxlength="255" '
            . 'style="width:100%" placeholder="Describe the media for accessibility"></td></tr>';
        echo '<tr><td>' . _('Sort Order') . '</td>';
        echo '<td><input type="number" name="sort_order" id="pa_media_sort" min="0" value="0"></td></tr>';
        echo '</table>';
        echo '<p><small>' . _('Accepted formats: JPEG, PNG, GIF, MP4, WebM, MOV.')
            . ($maxUploadSize > 0 ? ' ' . sprintf(_('Maximum image size: %s bytes (videos may use Attachments/YouTube delegation).'), number_format($maxUploadSize)) : '')
            . '</small></p>';
        echo '<p><button type="submit" name="pa_media_upload" id="pa_media_upload_btn" value="1">' . _('Upload Media') . '</button></p>';
        echo '<script>
(function () {
    var btn = document.getElementById("pa_media_upload_btn");
    if (!btn) { return; }
    btn.addEventListener("click", function (e) {
        var file = document.getElementById("pa_media_file");
        if (!file || !file.files || !file.files.length) {
            e.preventDefault();
            alert(' . json_encode(_('Please choose a file first.')) . ');
            return;
        }
        var form = btn.closest("form");
        if (form) {
            form.setAttribute("enctype", "multipart/form-data");
            form.setAttribute("encoding", "multipart/form-data");
            var tabs = form.querySelector("input[name=\"_tabs_sel\"]");
            if (tabs) { tabs.value = "product_media"; }
        }
    });
})();
</script>';
        echo '</fieldset>';
    }

    public function handleDelete(string $stockId): void
    {
        $this->deleteAllMediaFiles($stockId);
    }

    private function handlePostActions(string $stockId): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $stockId === '') {
            return;
        }

        if (isset($_POST['pa_media_upload'])) {
            if (isset($_FILES['media_file'])) {
                $this->handleImageUpload($stockId, $_FILES['media_file']);
            } else {
                $maxPost = ini_get('post_max_size') ?: 'unknown';
                $maxUpload = ini_get('upload_max_filesize') ?: 'unknown';
                display_error(sprintf(
                    _('No file received. Check PHP post_max_size (%s) / upload_max_filesize (%s) and web server limits.'),
                    $maxPost,
                    $maxUpload
                ));
            }
            return;
        }

        if (isset($_POST['pa_media_delete'])) {
            $mediaId = (int)$_POST['pa_media_delete'];
            if ($mediaId > 0) {
                $mediaItem = $this->dao->getMediaItem($mediaId);
                if ($mediaItem && $mediaItem['stock_id'] === $stockId) {
                    $this->deleteMediaFile((string)($mediaItem['url'] ?? ''));
                    $this->dao->deleteMedia($mediaId);
                    display_notification(_("Media item deleted."));
                }
            }
            return;
        }
    }

    private function handleImageUpload(string $stockId, array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                    display_error(sprintf(
                        _('File exceeds PHP upload_max_filesize (%s). Increase upload_max_filesize/post_max_size in php.ini.'),
                        ini_get('upload_max_filesize') ?: 'unknown'
                    ));
                    break;
                case UPLOAD_ERR_FORM_SIZE:
                    display_error(_('File exceeds the form MAX_FILE_SIZE limit.'));
                    break;
                case UPLOAD_ERR_PARTIAL:
                    display_error(_('Upload was interrupted — only part of the file was received.'));
                    break;
                default:
                    display_error(_('File upload failed or empty.'));
            }
            return;
        }

        if ($file['size'] <= 0) {
            display_error(_('File upload failed or empty.'));
            return;
        }

        $allowedImageTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        $allowedVideoTypes = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string)$finfo->file($file['tmp_name']);
        $isImage = isset($allowedImageTypes[$mimeType]);
        $isVideo = isset($allowedVideoTypes[$mimeType]);

        if (!$isImage && !$isVideo) {
            display_error(_('Only JPEG/PNG/GIF images or MP4/WebM/MOV videos are accepted.'));
            return;
        }

        global $SysPrefs;
        $maxSize = isset($SysPrefs->max_image_size) ? (int)$SysPrefs->max_image_size : 500000;
        if ($isImage && $maxSize > 0 && $file['size'] > $maxSize) {
            display_error(sprintf(
                _('File exceeds maximum image size of %s bytes.'),
                number_format($maxSize)
            ));
            return;
        }

        $mediaDir = $isVideo ? (company_path() . '/attachments') : (company_path() . '/images');
        if (!is_dir($mediaDir)) {
            @mkdir($mediaDir, 0755, true);
        }

        $ext = $isImage ? $allowedImageTypes[$mimeType] : $allowedVideoTypes[$mimeType];
        $cleanStockId = function_exists('item_img_name') ? item_img_name($stockId) : preg_replace('/[^a-zA-Z0-9_-]/', '_', $stockId);
        $filename = $cleanStockId . '-' . uniqid('', true) . '.' . $ext;
        $dest = $mediaDir . '/' . $filename;

        $altText = trim((string)($_POST['alt_text'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        $stored = $this->storeViaAttachmentsHook((string)$file['tmp_name'], $dest, (string)($file['name'] ?? $filename), $mimeType, (int)$file['size'], $stockId);
        if (!$stored['ok']) {
            display_error($stored['error'] ?? _('Failed to save uploaded file.'));
            return;
        }

        $storedUrl = (string)($stored['url'] ?? ('images/' . $filename));
        $mediaType = (string)($stored['media_type'] ?? 'image');
        $this->dao->addMedia($stockId, $storedUrl, $altText, $sortOrder, $mediaType, false, '');
        $this->createMediaRelatedLink($stockId, $stored);
        display_notification(_('Media uploaded successfully.'));
    }

    /**
     * Try Attachments module hook first; fall back to local move.
     *
     * @return array{ok:bool,error?:string,url?:string,file_path?:string,media_type?:string,storage?:string}
     */
    private function storeViaAttachmentsHook(string $tmpName, string $destPath, string $originalName, string $mime, int $size, string $stockId): array
    {
        $payload = [
            'file_path' => $tmpName,
            'dest_path' => $destPath,
            'original_name' => $originalName,
            'mime_type' => $mime,
            'file_size' => $size,
            'stock_id' => $stockId,
            'entity_type' => 'stock_master',
            'entity_id' => $stockId,
            'is_uploaded' => true,
            'allow_local_fallback' => false,
        ];
        if (function_exists('hook_invoke_first')) {
            try {
                $res = hook_invoke_first('attachments_store_media', $payload);
                if (is_array($res) && !empty($res['ok'])) {
                    $res['media_type'] = (strpos($mime, 'video/') === 0 || ($res['storage'] ?? '') === 'youtube') ? 'video' : 'image';
                    return $res;
                }
                if (is_array($res) && isset($res['ok']) && empty($res['ok']) && !empty($res['error'])) {
                    return $res;
                }
            } catch (\Throwable $e) {
                // fall back to local
            }
        }

        if (!@move_uploaded_file($tmpName, $destPath)) {
            return ['ok' => false, 'error' => _('Failed to save uploaded file.')];
        }
        $isVideo = (strpos($mime, 'video/') === 0);
        $url = $isVideo ? ('attachments/' . basename($destPath)) : ('images/' . basename($destPath));
        return ['ok' => true, 'storage' => 'local', 'file_path' => $destPath, 'url' => $url, 'media_type' => $isVideo ? 'video' : 'image'];
    }

    private function createMediaRelatedLink(string $stockId, array $stored): void
    {
        $url = (string)($stored['url'] ?? $stored['file_path'] ?? '');
        if (!empty($stored['attachment_id'])) {
            $rhsId = (string)$stored['attachment_id'];
        } elseif ($url !== '') {
            $rhsId = $url;
        } else {
            return;
        }
        $dtoClass = '\\ksfraser\\RelatedTo\\DTO\\RelatedRecordDto';
        if (function_exists('hook_invoke') && class_exists($dtoClass)) {
            try {
                $dto = new $dtoClass('item', $stockId, 'attachment', $rhsId, 'media');
                hook_invoke('ksf_FA_RelatedTo', 'RELATE_RECORDS', $dto, null);
            } catch (\Throwable $e) {
            }
        }
        $payload = [
            'lhs_type' => 'item',
            'lhs_id' => $stockId,
            'rhs_type' => 'attachment',
            'rhs_id' => $rhsId,
            'link_role' => 'media',
            'meta' => [
                'url' => $url,
                'name' => (string)($stored['original_name'] ?? basename($url)),
                'storage' => (string)($stored['storage'] ?? 'local'),
            ],
        ];
        try {
            if (function_exists('hook_invoke_all')) {
                hook_invoke_all('related_link_create', $payload);
            }
        } catch (\Throwable $e) {
        }
    }

    private function nextImageIndex(string $imageDir, string $cleanStockId): int
    {
        $index = 1;
        while (count(glob($imageDir . '/' . $cleanStockId . '-' . $index . '.*')) > 0) {
            $index++;
        }
        return $index;
    }

    private function deleteMediaFile(string $url): void
    {
        if ($url === '' || preg_match('#^https?://#i', $url)) {
            return;
        }
        $path = company_path() . '/images' . '/' . basename($url);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function deleteAllMediaFiles(string $stockId): void
    {
        $mediaItems = $this->dao->getProductMedia($stockId);
        foreach ($mediaItems as $item) {
            $this->deleteMediaFile((string)($item['url'] ?? ''));
            $this->dao->deleteMedia((int)($item['id'] ?? 0));
        }
    }

    private function findPrimaryImage(string $stockId): ?string
    {
        $imageDir = company_path() . '/images';
        $cleanName = item_img_name($stockId);
        foreach (['jpg', 'png', 'gif'] as $ext) {
            $path = $imageDir . '/' . $cleanName . '.' . $ext;
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function getImageUrl(string $absolutePath): string
    {
        global $path_to_root;
        $companyPath = company_path();
        $relative = str_replace($companyPath, '', $absolutePath);
        return $path_to_root . '/company' . $relative;
    }

    private function resolveMediaUrl(string $url, string $imageDir): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        $path = $imageDir . '/' . basename($url);
        if (is_file($path)) {
            return $this->getImageUrl($path);
        }
        return $url;
    }
}
