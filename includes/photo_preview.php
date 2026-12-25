<dialog id="photo-preview" aria-labelledby="photo-preview-title">
    <div class="preview-toolbar">
        <h2 id="photo-preview-title"></h2>
        <div class="preview-navigation">
            <button type="button" class="dialog-close" aria-label="Previous photo" title="Previous photo" data-step="-1"><?= icon('ChevronLeft') ?></button>
            <span aria-live="polite"></span>
            <button type="button" class="dialog-close" aria-label="Next photo" title="Next photo" data-step="1"><?= icon('ChevronRight') ?></button>
        </div>
        <button type="button" class="dialog-close" commandfor="photo-preview" command="close" aria-label="Close preview" title="Close preview" autofocus>
            <?= icon('X', 22) ?>
        </button>
    </div>
    <div class="preview-stage">
        <button type="button" aria-label="Zoom photo" aria-pressed="false"><img alt=""></button>
        <p role="status" hidden>Photo unavailable</p>
    </div>
</dialog>
