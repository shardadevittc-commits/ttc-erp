import html2pdf from 'html2pdf.js';

const downloadButton = document.querySelector('[data-download-final-tc]');
const printButton = document.querySelector('[data-print-final-tc]');

if (downloadButton) {
    downloadButton.addEventListener('click', async () => {
        const certificate = document.getElementById('final-test-certificate');

        if (!certificate) {
            window.alert('The Test Certificate is not available for download.');
            return;
        }

        const originalText = downloadButton.innerHTML;
        downloadButton.disabled = true;
        downloadButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Preparing PDF...';

        try {
            await html2pdf()
                .set({
                    margin: [8, 6, 8, 6],
                    filename: downloadButton.dataset.filename || 'final-test-certificate.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        backgroundColor: '#ffffff',
                        scrollY: 0,
                    },
                    jsPDF: {
                        unit: 'mm',
                        format: 'a4',
                        orientation: 'portrait',
                    },
                    pagebreak: {
                        mode: ['css', 'legacy'],
                        avoid: ['.tc-section', '.tc-signatures'],
                    },
                })
                .from(certificate)
                .save();
        } catch (error) {
            console.error('Final TC PDF generation failed.', error);
            window.alert('Unable to generate the Test Certificate PDF. Please use Print and save it as a PDF.');
        } finally {
            downloadButton.disabled = false;
            downloadButton.innerHTML = originalText;
        }
    });
}

if (printButton) {
    let printRoot = null;

    const cleanupPrintRoot = () => {
        document.body.classList.remove('final-tc-printing');
        printRoot?.remove();
        printRoot = null;
        window.removeEventListener('afterprint', cleanupPrintRoot);
    };

    printButton.addEventListener('click', () => {
        const certificate = document.getElementById('final-test-certificate');

        if (!certificate) {
            window.alert('The Test Certificate is not available for printing.');
            return;
        }

        cleanupPrintRoot();
        printRoot = document.createElement('div');
        printRoot.id = 'final-tc-print-root';

        const certificateCopy = certificate.cloneNode(true);
        certificateCopy.removeAttribute('id');
        printRoot.appendChild(certificateCopy);
        document.body.appendChild(printRoot);
        document.body.classList.add('final-tc-printing');
        window.addEventListener('afterprint', cleanupPrintRoot, { once: true });

        window.requestAnimationFrame(() => {
            window.print();
        });
    });
}
