document.addEventListener('alpine:init', function() {
    function formatTime(sec) {
        if (!isFinite(sec) || sec < 0) return '0:00';
        const m = Math.floor(sec / 60);
        const s = Math.floor(sec % 60);
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    if (window.__msfAudioFormRegistered) return;
    window.__msfAudioFormRegistered = true;
    Alpine.data('msfAudioForm', function() {
        return {
            previewItem: null,
            playing: false,
            progress: 0,
            timeText: '0:00 / 0:00',
            init() {
                const input = this.$el.querySelector('.msf-audio-input') || this.$el.querySelector('input[type="file"]');
                if (!input) return;
                input.addEventListener('change', (e) => {
                    if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                    this.previewItem = null;
                    this.playing = false;
                    this.progress = 0;
                    this.timeText = '0:00 / 0:00';
                    const file = e.target.files?.[0];
                    if (file && file.type.startsWith('audio/')) {
                        this.previewItem = { url: URL.createObjectURL(file), name: file.name };
                    }
                });
                this.$el.closest('form')?.addEventListener('reset', () => {
                    if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                    this.previewItem = null;
                });
            },
            clearPreview() {
                if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                this.previewItem = null;
                this.playing = false;
                this.progress = 0;
                this.timeText = '0:00 / 0:00';
                const input = this.$el.querySelector('.msf-audio-input') || this.$el.querySelector('input[type="file"]');
                if (input) input.value = '';
            },
            bindPreviewPlayer() {
                const el = this.$refs.previewAudio;
                if (!el || !el.src) return;
                const self = this;
                function updateProgress() {
                    const d = el.duration;
                    const c = el.currentTime;
                    if (d > 0) self.progress = (c / d) * 100;
                    self.timeText = formatTime(c) + ' / ' + formatTime(d);
                }
                function setPlaying() { self.playing = !el.paused; }
                el.addEventListener('timeupdate', updateProgress);
                el.addEventListener('loadedmetadata', updateProgress);
                el.addEventListener('play', setPlaying);
                el.addEventListener('pause', setPlaying);
                el.addEventListener('ended', () => { self.playing = false; self.progress = 0; });
                updateProgress();
            },
            togglePreviewPlay() {
                const el = this.$refs.previewAudio;
                if (!el) return;
                if (el.paused) el.play(); else el.pause();
                this.playing = !el.paused;
            },
            seekPreview(val) {
                const el = this.$refs.previewAudio;
                if (!el || !isFinite(el.duration)) return;
                el.currentTime = (parseFloat(val) / 100) * el.duration;
                this.progress = parseFloat(val);
            }
        };
    });

    if (window.__msfAudioListFormRegistered) return;
    window.__msfAudioListFormRegistered = true;
    Alpine.data('msfAudioListForm', function() {
        return {
            previewItems: [],
            previewFiles: [],
            init() {
                const input = this.$el.querySelector('.msf-audio-list-input') || this.$el.querySelector('input[type="file"]');
                if (!input) return;
                this._fileInput = input;
                input.addEventListener('change', (e) => {
                    this.previewItems.forEach(p => URL.revokeObjectURL(p.url));
                    this.previewItems = [];
                    this.previewFiles = [];
                    const files = e.target.files;
                    if (files) {
                        for (let i = 0; i < files.length; i++) {
                            if (files[i].type.startsWith('audio/')) {
                                this.previewItems.push({
                                    url: URL.createObjectURL(files[i]),
                                    name: files[i].name
                                });
                                this.previewFiles.push(files[i]);
                            }
                        }
                    }
                });
                this.$el.closest('form')?.addEventListener('reset', () => {
                    this.previewItems.forEach(p => URL.revokeObjectURL(p.url));
                    this.previewItems = [];
                    this.previewFiles = [];
                });
            },
            removePreviewItem(index) {
                if (this.previewItems[index]) URL.revokeObjectURL(this.previewItems[index].url);
                this.previewItems.splice(index, 1);
                this.previewFiles.splice(index, 1);
                const input = this._fileInput || this.$el.querySelector('input[type="file"]');
                if (input && this.previewFiles.length >= 0) {
                    const dt = new DataTransfer();
                    this.previewFiles.forEach(f => dt.items.add(f));
                    input.files = dt.files;
                }
            }
        };
    });

    if (window.__msfAudioPopupRegistered) return;
    window.__msfAudioPopupRegistered = true;
    Alpine.data('msfAudioPopup', function() {
        return {
            open: false,
            src: '',
            fileName: '',
            playing: false,
            progress: 0,
            timeText: '0:00 / 0:00',
            popupId: 'msf-audio-' + Math.random().toString(36).slice(2),
            show(detail) {
                this.src = detail?.src || '';
                this.fileName = detail?.fileName || '';
                if (this.src) {
                    this.$nextTick(() => {
                        const el = this.$refs.audioEl;
                        if (el) {
                            el.src = this.src;
                            this.bindPlayer(el);
                        }
                    });
                }
                this.open = true;
                try {
                    if (typeof Alpine !== 'undefined' && Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').register(this.popupId, () => this.close());
                    }
                } catch (_) {}
            },
            bindPlayer(el) {
                const self = this;
                function updateProgress() {
                    const d = el.duration;
                    const c = el.currentTime;
                    if (d > 0) self.progress = (c / d) * 100;
                    self.timeText = formatTime(c) + ' / ' + formatTime(d);
                }
                function setPlaying() { self.playing = !el.paused; }
                el.addEventListener('timeupdate', updateProgress);
                el.addEventListener('loadedmetadata', updateProgress);
                el.addEventListener('play', setPlaying);
                el.addEventListener('pause', setPlaying);
                el.addEventListener('ended', () => { self.playing = false; self.progress = 0; });
                updateProgress();
            },
            togglePlay() {
                const el = this.$refs.audioEl;
                if (!el) return;
                if (el.paused) el.play(); else el.pause();
                this.playing = !el.paused;
            },
            seek(val) {
                const el = this.$refs.audioEl;
                if (!el || !isFinite(el.duration)) return;
                el.currentTime = (parseFloat(val) / 100) * el.duration;
                this.progress = parseFloat(val);
            },
            close() {
                const el = this.$refs.audioEl;
                if (el) {
                    el.pause();
                    el.removeAttribute('src');
                    el.load();
                }
                this.playing = false;
                this.progress = 0;
                this.timeText = '0:00 / 0:00';
                this.open = false;
                try {
                    if (typeof Alpine !== 'undefined' && Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').unregister(this.popupId);
                    }
                } catch (_) {}
            }
        };
    });

    if (window.__msfAudioListItemRegistered) return;
    window.__msfAudioListItemRegistered = true;
    Alpine.data('msfAudioListItem', function() {
        return {
            playing: false,
            progress: 0,
            timeText: '0:00 / 0:00',
            init() {
                const el = this.$refs.audioEl;
                if (!el) return;
                const self = this;
                function updateProgress() {
                    const d = el.duration;
                    const c = el.currentTime;
                    if (d > 0) self.progress = (c / d) * 100;
                    self.timeText = formatTime(c) + ' / ' + formatTime(d);
                }
                function setPlaying() { self.playing = !el.paused; }
                el.addEventListener('timeupdate', updateProgress);
                el.addEventListener('loadedmetadata', updateProgress);
                el.addEventListener('play', setPlaying);
                el.addEventListener('pause', setPlaying);
                el.addEventListener('ended', () => { self.playing = false; self.progress = 0; });
                updateProgress();
            },
            togglePlay() {
                const el = this.$refs.audioEl;
                if (!el) return;
                if (el.paused) el.play(); else el.pause();
                this.playing = !el.paused;
            },
            seek(val) {
                const el = this.$refs.audioEl;
                if (!el || !isFinite(el.duration)) return;
                el.currentTime = (parseFloat(val) / 100) * el.duration;
                this.progress = parseFloat(val);
            }
        };
    });

    if (window.__msfAudioListPopupRegistered) return;
    window.__msfAudioListPopupRegistered = true;
    Alpine.data('msfAudioListPopup', function() {
        return {
            open: false,
            items: [],
            popupId: 'msf-audio-list-' + Math.random().toString(36).slice(2),
            show(detail) {
                this.items = detail?.items || [];
                this.open = true;
                try {
                    if (typeof Alpine !== 'undefined' && Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').register(this.popupId, () => this.close());
                    }
                } catch (_) {}
            },
            close() {
                const root = this.$refs?.audioListWrapper || this.$el;
                if (root) {
                    root.querySelectorAll('audio').forEach((a) => {
                        a.pause();
                        a.removeAttribute('src');
                        a.load();
                    });
                }
                this.open = false;
                try {
                    if (typeof Alpine !== 'undefined' && Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').unregister(this.popupId);
                    }
                } catch (_) {}
            }
        };
    });

    if (window.__msfPosterPreviewRegistered) return;
    window.__msfPosterPreviewRegistered = true;
    Alpine.data('msfPosterPreview', function() {
        return {
            previewUrl: null,
            init() {
                const self = this;
                function bindInputs() {
                    const inputs = self.$el.querySelectorAll('input[type="file"]');
                    inputs.forEach((input) => {
                        if (input.dataset.msfPosterBound) return;
                        input.dataset.msfPosterBound = '1';
                        input.addEventListener('change', (e) => {
                            if (self.previewUrl) URL.revokeObjectURL(self.previewUrl);
                            self.previewUrl = null;
                            const file = e.target.files?.[0];
                            if (file && (file.type.startsWith('image/') || /\.(jpe?g|png|gif|webp)$/i.test(file.name))) {
                                self.previewUrl = URL.createObjectURL(file);
                            }
                        });
                    });
                }
                bindInputs();
                this.$nextTick(bindInputs);
                this.$el.closest('form')?.addEventListener('reset', () => {
                    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                    this.previewUrl = null;
                });
            }
        };
    });

    if (window.__msfVideoFormRegistered) return;
    window.__msfVideoFormRegistered = true;
    Alpine.data('msfVideoForm', function() {
        return {
            previewItem: null,
            init() {
                const input = this.$el.querySelector('.msf-video-input') || this.$el.querySelector('input[type="file"]');
                if (!input) return;
                input.addEventListener('change', (e) => {
                    if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                    this.previewItem = null;
                    const file = e.target.files?.[0];
                    if (file && file.type.startsWith('video/')) {
                        this.previewItem = { url: URL.createObjectURL(file), name: file.name };
                    }
                });
                this.$el.closest('form')?.addEventListener('reset', () => {
                    if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                    this.previewItem = null;
                });
            },
            clearPreview() {
                if (this.previewItem) URL.revokeObjectURL(this.previewItem.url);
                this.previewItem = null;
                const input = this.$el.querySelector('.msf-video-input') || this.$el.querySelector('input[type="file"]');
                if (input) input.value = '';
            }
        };
    });

    if (window.__msfVideoListFormRegistered) return;
    window.__msfVideoListFormRegistered = true;
    Alpine.data('msfVideoListForm', function() {
        return {
            previewItems: [],
            previewFiles: [],
            init() {
                const input = this.$el.querySelector('.msf-video-list-input') || this.$el.querySelector('input[type="file"]');
                if (!input) return;
                this._fileInput = input;
                input.addEventListener('change', (e) => {
                    this.previewItems.forEach(p => URL.revokeObjectURL(p.url));
                    this.previewItems = [];
                    this.previewFiles = [];
                    const files = e.target.files;
                    if (files) {
                        for (let i = 0; i < files.length; i++) {
                            if (files[i].type.startsWith('video/')) {
                                this.previewItems.push({
                                    url: URL.createObjectURL(files[i]),
                                    name: files[i].name
                                });
                                this.previewFiles.push(files[i]);
                            }
                        }
                    }
                });
                this.$el.closest('form')?.addEventListener('reset', () => {
                    this.previewItems.forEach(p => URL.revokeObjectURL(p.url));
                    this.previewItems = [];
                    this.previewFiles = [];
                });
            },
            removePreviewItem(index) {
                if (this.previewItems[index]) URL.revokeObjectURL(this.previewItems[index].url);
                this.previewItems.splice(index, 1);
                this.previewFiles.splice(index, 1);
                const input = this._fileInput || this.$el.querySelector('input[type="file"]');
                if (input && this.previewFiles.length >= 0) {
                    const dt = new DataTransfer();
                    this.previewFiles.forEach(f => dt.items.add(f));
                    input.files = dt.files;
                }
            }
        };
    });

    if (window.__msfVideoPopupRegistered) return;
    window.__msfVideoPopupRegistered = true;
    Alpine.data('msfVideoPopup', function() {
        return {
            open: false,
            src: '',
            poster: '',
            fileName: '',
            popupId: 'msf-video-' + Math.random().toString(36).slice(2),
            show(detail) {
                this.src = detail?.src || '';
                this.poster = detail?.poster || '';
                this.fileName = detail?.fileName || '';
                this.$nextTick(() => {
                    const el = this.$refs.videoEl;
                    if (el) {
                        el.src = this.src;
                        el.poster = this.poster;
                    }
                });
                this.open = true;
                try {
                    if (Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').register(this.popupId, () => this.close());
                    }
                } catch (_) {}
            },
            close() {
                const el = this.$refs.videoEl;
                if (el) {
                    el.pause();
                    el.removeAttribute('src');
                    el.removeAttribute('poster');
                    el.load();
                }
                this.poster = '';
                this.open = false;
                try {
                    if (Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').unregister(this.popupId);
                    }
                } catch (_) {}
            }
        };
    });

    if (window.__msfVideoListPopupRegistered) return;
    window.__msfVideoListPopupRegistered = true;
    Alpine.data('msfVideoListPopup', function() {
        return {
            open: false,
            items: [],
            popupId: 'msf-video-list-' + Math.random().toString(36).slice(2),
            show(detail) {
                this.items = detail?.items || [];
                this.open = true;
                try {
                    if (Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').register(this.popupId, () => this.close());
                    }
                } catch (_) {}
            },
            close() {
                const root = this.$refs.videoListWrapper || this.$el;
                if (root) {
                    root.querySelectorAll('video').forEach((v) => {
                        v.pause();
                        v.removeAttribute('src');
                        v.load();
                    });
                }
                this.open = false;
                try {
                    if (Alpine.store && Alpine.store('overlays')) {
                        Alpine.store('overlays').unregister(this.popupId);
                    }
                } catch (_) {}
            }
        };
    });
});
