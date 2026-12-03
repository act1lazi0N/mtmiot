// Đổi ảnh lớn khi bấm ảnh nhỏ ở trang chi tiết sản phẩm.
document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');

    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            if (main) {
                main.src = thumb.dataset.galleryThumb;
            }
            thumbs.forEach((t) => {
                t.classList.toggle('border-brand-600', t === thumb);
                t.classList.toggle('border-slate-200', t !== thumb);
            });
        });
    });
});
