(function(window, document) {
    function ensureHtml2Canvas() {
        if (window.html2canvas) {
            return Promise.resolve(window.html2canvas);
        }

        return new Promise(function(resolve, reject) {
            var script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
            script.onload = function() {
                if (window.html2canvas) {
                    resolve(window.html2canvas);
                } else {
                    reject(new Error('html2canvas failed to load.'));
                }
            };
            script.onerror = function() {
                reject(new Error('Unable to load html2canvas.'));
            };
            document.head.appendChild(script);
        });
    }

    function openPrintWindow(markup) {
        var printWindow = window.open('', '_blank', 'width=420,height=900');
        if (!printWindow) {
            throw new Error('Pop-up blocked. Please allow pop-ups for printing.');
        }

        printWindow.document.open();
        printWindow.document.write(markup);
        printWindow.document.close();
        return printWindow;
    }

    function buildPrintDocument(content, title) {
        var bootstrapCss = new URL('./css/bootstrap.min.css', window.location.href).href;
        var appCss = new URL('./css/app.css', window.location.href).href;
        return [
            '<!DOCTYPE html>',
            '<html lang="en">',
            '<head>',
            '<meta charset="UTF-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1.0">',
            '<title>' + (title || 'Receipt Print') + '</title>',
            '<link rel="stylesheet" href="' + bootstrapCss + '">',
            '<link rel="stylesheet" href="' + appCss + '">',
            '</head>',
            '<body>',
            content,
            '<script>',
            'window.onload = function(){ setTimeout(function(){ window.print(); setTimeout(function(){ window.close(); }, 250); }, 250); };',
            '<\/script>',
            '</body>',
            '</html>'
        ].join('');
    }

    function cloneForPrint(element) {
        var wrapper = document.createElement('div');
        wrapper.className = 'print-scope';
        wrapper.appendChild(element.cloneNode(true));
        return wrapper.outerHTML;
    }

    function browserPrint(element, options) {
        var title = options && options.title ? options.title : 'Receipt Print';
        var markup = buildPrintDocument(cloneForPrint(element), title);
        openPrintWindow(markup);
    }

    function imagePrint(element, options) {
        var title = options && options.title ? options.title : 'Thermal Receipt Print';
        return ensureHtml2Canvas().then(function(html2canvas) {
            return html2canvas(element, {
                backgroundColor: '#ffffff',
                scale: 2,
                useCORS: true
            });
        }).then(function(canvas) {
            var imageMarkup = [
                '<div class="print-scope" style="width:80mm;max-width:80mm;margin:0 auto;text-align:center;">',
                '<img src="' + canvas.toDataURL('image/png') + '" alt="Receipt" style="width:78mm;display:block;margin:0 auto;">',
                '</div>'
            ].join('');
            var markup = buildPrintDocument(imageMarkup, title);
            openPrintWindow(markup);
        }).catch(function(error) {
            console.error(error);
            alert('Image-based print is unavailable right now. Falling back to browser print.');
            browserPrint(element, options);
        });
    }

    window.receiptPrinter = {
        print: function(elementId, options) {
            var element = document.getElementById(elementId);
            if (!element) {
                alert('Receipt container not found.');
                return;
            }

            var printerType = options && options.printerType ? options.printerType : 'browser';
            if (printerType === 'thermal') {
                imagePrint(element, options);
                return;
            }
            browserPrint(element, options);
        },
        printAsImage: function(elementId, options) {
            var element = document.getElementById(elementId);
            if (!element) {
                alert('Receipt container not found.');
                return;
            }
            imagePrint(element, options);
        }
    };
})(window, document);
