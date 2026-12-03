// Script riêng cho khu vực quản trị (tách khỏi app.js để trang bán hàng không phải tải CKEditor).

/**
 * Gắn CKEditor 5 vào mọi textarea[data-editor].
 * CKEditor chỉ được tải khi trang có ô soạn thảo, các trang admin khác không phải tải thêm.
 * Bản ClassicEditor gắn vào textarea tự cập nhật lại nội dung textarea khi form được gửi.
 */
async function initEditors() {
    const textareas = document.querySelectorAll('textarea[data-editor]');

    if (textareas.length === 0) {
        return;
    }

    const [
        {
            ClassicEditor,
            Essentials,
            Paragraph,
            Heading,
            Bold,
            Italic,
            Underline,
            Link,
            AutoLink,
            List,
            BlockQuote,
            Table,
            TableToolbar,
            Autoformat,
            PasteFromOffice,
        },
        { default: viTranslations },
    ] = await Promise.all([
        import('ckeditor5'),
        import('ckeditor5/translations/vi.js'),
        import('ckeditor5/ckeditor5.css'),
    ]);

    // Chiều cao tối thiểu của vùng soạn thảo (không sửa app.css).
    const style = document.createElement('style');
    // Tailwind preflight xóa kiểu danh sách/tiêu đề, nên trả lại cho vùng soạn thảo.
    style.textContent = `
        .ck-editor__editable_inline { min-height: 250px; }
        .ck-content ul { list-style: disc; padding-left: 1.5rem; }
        .ck-content ol { list-style: decimal; padding-left: 1.5rem; }
        .ck-content h2 { font-size: 1.25rem; font-weight: 600; }
        .ck-content h3 { font-size: 1.125rem; font-weight: 600; }
        .ck-content p, .ck-content ul, .ck-content ol, .ck-content table { margin: 0.5rem 0; }
        .ck-content td, .ck-content th { border: 1px solid #e2e8f0; padding: 0.25rem 0.5rem; }
        .ck-content blockquote { border-left: 4px solid #cbd5e1; padding-left: 0.75rem; color: #475569; }
    `;
    document.head.append(style);

    textareas.forEach((textarea) => {
        ClassicEditor.create({
            attachTo: textarea,
            licenseKey: 'GPL',
            language: 'vi',
            translations: [viTranslations],
            plugins: [
                Essentials,
                Paragraph,
                Heading,
                Bold,
                Italic,
                Underline,
                Link,
                AutoLink,
                List,
                BlockQuote,
                Table,
                TableToolbar,
                Autoformat,
                PasteFromOffice,
            ],
            toolbar: [
                'undo', 'redo', '|',
                'heading', '|',
                'bold', 'italic', 'underline', 'link', '|',
                'bulletedList', 'numberedList', 'blockQuote', 'insertTable',
            ],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Đoạn văn', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Tiêu đề 2', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Tiêu đề 3', class: 'ck-heading_heading3' },
                ],
            },
            link: {
                defaultProtocol: 'https://',
            },
            table: {
                contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'],
            },
        }).catch((error) => {
            // Lỗi khởi tạo thì vẫn còn textarea thường để nhập HTML.
            console.error(error);
        });
    });
}

initEditors();
