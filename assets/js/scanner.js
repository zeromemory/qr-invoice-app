/**
 * QR Code Scanner Module
 * Uses html5-qrcode library for camera-based scanning
 */

class QRScanner {
    constructor(options = {}) {
        this.elementId = options.elementId || 'qr-reader';
        this.onScanSuccess = options.onScanSuccess || this.defaultSuccessHandler;
        this.onScanError = options.onScanError || this.defaultErrorHandler;
        this.processUrl = options.processUrl || '../api/process-scan.php';
        this.csrfToken = options.csrfToken || '';

        this.scanner = null;
        this.isScanning = false;
        this.currentCamera = 'environment'; // 'environment' for back, 'user' for front
        this.cameras = [];

        this.init();
    }

    async init() {
        try {
            // Get available cameras
            this.cameras = await Html5Qrcode.getCameras();

            if (this.cameras.length === 0) {
                this.showError('No cameras found. Please ensure camera access is allowed.');
                return;
            }

            // Initialize scanner
            this.scanner = new Html5Qrcode(this.elementId);

            // Show camera selection if multiple cameras available
            if (this.cameras.length > 1) {
                this.showCameraToggle();
            }

            // Start scanning
            await this.startScanning();
        } catch (err) {
            console.error('Scanner initialization error:', err);
            this.showError('Failed to initialize camera. Please check permissions.');
        }
    }

    async startScanning() {
        if (this.isScanning) {
            return;
        }

        const config = {
            fps: 10,
            qrbox: 300,
            aspectRatio: 1.0
        };

        try {
            // Determine camera facing mode
            const facingMode = this.currentCamera;

            await this.scanner.start(
                { facingMode: facingMode },
                config,
                (decodedText) => this.handleScanSuccess(decodedText),
                (errorMessage) => this.handleScanError(errorMessage)
            );

            this.isScanning = true;
            this.updateCameraButtons();
            this.showStatus('Scanner active. Position QR code in the frame.', 'info');
        } catch (err) {
            console.error('Failed to start scanner:', err);
            this.showError('Failed to start camera. Please try again.');
        }
    }

    async stopScanning() {
        if (!this.isScanning || !this.scanner) {
            return;
        }

        try {
            await this.scanner.stop();
            this.isScanning = false;
            this.updateCameraButtons();
        } catch (err) {
            console.error('Failed to stop scanner:', err);
        }
    }

    async switchCamera() {
        await this.stopScanning();
        this.currentCamera = this.currentCamera === 'environment' ? 'user' : 'environment';
        await this.startScanning();
    }

    handleScanSuccess(decodedText) {
        // Visual feedback
        const readerElement = document.getElementById(this.elementId);
        readerElement.classList.add('scan-success');
        setTimeout(() => readerElement.classList.remove('scan-success'), 500);

        // Stop scanning temporarily
        this.stopScanning();

        // Show success message
        this.showStatus('QR Code detected! Processing...', 'success');

        // Process the scanned data
        this.processQRData(decodedText);
    }

    handleScanError(errorMessage) {
        // Most errors are just "no QR code found" which is normal during scanning
        // Only log actual errors
        if (!errorMessage.includes('No MultiFormat Readers') &&
            !errorMessage.includes('No QR code found')) {
            console.warn('Scan error:', errorMessage);
        }
    }

    async processQRData(qrData) {
        try {
            const response = await fetch(this.processUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    qr_data: qrData,
                    csrf_token: this.csrfToken
                })
            });

            const result = await response.json();

            if (result.success) {
                this.onScanSuccess(result);
            } else {
                this.onScanError(result.error || 'Failed to process QR code');
                // Resume scanning after error
                setTimeout(() => this.startScanning(), 2000);
            }
        } catch (err) {
            console.error('Process error:', err);
            this.onScanError('Network error. Please try again.');
            setTimeout(() => this.startScanning(), 2000);
        }
    }

    defaultSuccessHandler(result) {
        // Redirect to invoice preview
        if (result.redirect) {
            window.location.href = result.redirect;
        } else if (result.invoice_id) {
            window.location.href = `invoice-preview.php?id=${result.invoice_id}`;
        }
    }

    defaultErrorHandler(error) {
        this.showStatus(error, 'danger');
    }

    showCameraToggle() {
        const container = document.getElementById(this.elementId);
        const toggleHtml = `
            <div class="camera-toggle mb-3">
                <button type="button" class="btn btn-outline-primary btn-camera" data-camera="environment">
                    <i class="bi bi-camera-video"></i> Back Camera
                </button>
                <button type="button" class="btn btn-outline-primary btn-camera" data-camera="user">
                    <i class="bi bi-camera-video-fill"></i> Front Camera
                </button>
            </div>
        `;

        container.insertAdjacentHTML('beforebegin', toggleHtml);

        // Add event listeners
        document.querySelectorAll('.btn-camera').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const camera = e.currentTarget.dataset.camera;
                if (camera !== this.currentCamera) {
                    this.currentCamera = camera;
                    await this.stopScanning();
                    await this.startScanning();
                }
            });
        });

        this.updateCameraButtons();
    }

    updateCameraButtons() {
        document.querySelectorAll('.btn-camera').forEach(btn => {
            if (btn.dataset.camera === this.currentCamera) {
                btn.classList.remove('btn-outline-primary');
                btn.classList.add('btn-primary');
            } else {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            }
        });
    }

    showStatus(message, type = 'info') {
        const statusContainer = document.getElementById('scanner-status');
        if (statusContainer) {
            statusContainer.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }
    }

    showError(message) {
        this.showStatus(message, 'danger');
    }

    // Manual QR input (fallback)
    enableManualInput() {
        const container = document.getElementById(this.elementId);
        const inputHtml = `
            <div class="manual-input mt-3">
                <div class="input-group">
                    <input type="text" class="form-control" id="manual-qr-input"
                           placeholder="Enter QR data manually...">
                    <button class="btn btn-primary" type="button" id="manual-qr-submit">
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('afterend', inputHtml);

        document.getElementById('manual-qr-submit').addEventListener('click', () => {
            const input = document.getElementById('manual-qr-input');
            if (input.value.trim()) {
                this.processQRData(input.value.trim());
            }
        });

        document.getElementById('manual-qr-input').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                document.getElementById('manual-qr-submit').click();
            }
        });
    }

    // Cleanup
    destroy() {
        this.stopScanning();
        if (this.scanner) {
            this.scanner.clear();
            this.scanner = null;
        }
    }
}

// Export for use in pages
window.QRScanner = QRScanner;
