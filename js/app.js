const app = {
    results: null,
    browserTests: {},

    init() {
        this.bindEvents();
        this.runBrowserTests();
    },

    bindEvents() {
        document.getElementById('runTests').addEventListener('click', () => this.runTests());
        document.getElementById('saveJson').addEventListener('click', () => this.saveJson());
        document.getElementById('uploadGithub').addEventListener('click', () => this.showGithubModal());
        document.getElementById('cancelGithub').addEventListener('click', () => this.hideGithubModal());
        document.getElementById('confirmGithub').addEventListener('click', () => this.uploadToGithub());
    },

    runBrowserTests() {
        this.browserTests = {
            localStorage: this.testLocalStorage(),
            sessionStorage: this.testSessionStorage(),
            webSocket: this.testWebSocket(),
            serviceWorker: this.testServiceWorker(),
            fetch: this.testFetch(),
            indexedDB: this.testIndexedDB(),
            geolocation: this.testGeolocation(),
            notifications: this.testNotifications(),
            clipboard: this.testClipboard(),
            crypto: this.testCrypto()
        };
    },

    testLocalStorage() {
        try {
            const test = '__test__';
            localStorage.setItem(test, test);
            localStorage.removeItem(test);
            return { supported: true, status: 'supported' };
        } catch (e) {
            return { supported: false, status: 'unsupported' };
        }
    },

    testSessionStorage() {
        try {
            const test = '__test__';
            sessionStorage.setItem(test, test);
            sessionStorage.removeItem(test);
            return { supported: true, status: 'supported' };
        } catch (e) {
            return { supported: false, status: 'unsupported' };
        }
    },

    testWebSocket() {
        return { supported: typeof WebSocket !== 'undefined', status: typeof WebSocket !== 'undefined' ? 'supported' : 'unsupported' };
    },

    testServiceWorker() {
        return { supported: 'serviceWorker' in navigator, status: 'serviceWorker' in navigator ? 'supported' : 'unsupported' };
    },

    testFetch() {
        return { supported: typeof fetch === 'function', status: typeof fetch === 'function' ? 'supported' : 'unsupported' };
    },

    testIndexedDB() {
        return { supported: 'indexedDB' in window, status: 'indexedDB' in window ? 'supported' : 'unsupported' };
    },

    testGeolocation() {
        return { supported: 'geolocation' in navigator, status: 'geolocation' in navigator ? 'supported' : 'unsupported' };
    },

    testNotifications() {
        return { supported: 'Notification' in window, status: 'Notification' in window ? 'supported' : 'unsupported' };
    },

    testClipboard() {
        return { supported: 'clipboard' in navigator || 'execCommand' in document, status: 'clipboard' in navigator || 'execCommand' in document ? 'supported' : 'unsupported' };
    },

    testCrypto() {
        return { supported: 'crypto' in window && 'subtle' in window.crypto, status: 'crypto' in window && 'subtle' in window.crypto ? 'supported' : 'unsupported' };
    },

    async runTests() {
        const hostName = document.getElementById('hostName').value.trim();
        if (!hostName) {
            this.showToast('Kérlek add meg a tárhely nevét!', 'error');
            return;
        }

        const btn = document.getElementById('runTests');
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span> Tesztelés...';

        const categories = document.querySelectorAll('.category');
        categories.forEach(cat => {
            cat.classList.remove('completed', 'failed', 'running');
            cat.querySelector('.category-status').className = 'category-status running';
            cat.querySelector('.category-status').textContent = 'Futtatás...';
            cat.querySelector('.progress-bar').style.width = '30%';
        });

        try {
            const response = await fetch('api/test.php');
            if (!response.ok) throw new Error('Hiba a teszt kérésben');
            
            const data = await response.json();
            data.host_info = {
                name: hostName,
                email: document.getElementById('contactEmail').value.trim(),
                notes: document.getElementById('notes').value.trim(),
                tested_at: new Date().toISOString(),
                url: window.location.href
            };
            data.javascript = this.browserTests;

            this.results = data;
            this.displayResults();

            categories.forEach(cat => {
                cat.classList.add('completed');
                cat.querySelector('.category-status').className = 'category-status supported';
                cat.querySelector('.category-status').textContent = 'Kész';
                cat.querySelector('.progress-bar').style.width = '100%';
            });

            btn.disabled = false;
            btn.innerHTML = '<span class="btn-icon">▶</span> Tesztek futtatása';
            this.showToast('Tesztelés sikeresen befejezve!', 'success');

        } catch (error) {
            console.error(error);
            categories.forEach(cat => {
                cat.classList.add('failed');
                cat.querySelector('.category-status').className = 'category-status unsupported';
                cat.querySelector('.category-status').textContent = 'Hiba';
            });
            btn.disabled = false;
            btn.innerHTML = '<span class="btn-icon">▶</span> Tesztek futtatása';
            this.showToast('Hiba a tesztelés során: ' + error.message, 'error');
        }
    },

    displayResults() {
        document.getElementById('resultsSection').style.display = 'block';
        
        const summary = this.calculateSummary();
        document.getElementById('resultsSummary').innerHTML = `
            <div class="summary-card success">
                <span class="count">${summary.supported}</span>
                <span class="label">Támogatott</span>
            </div>
            <div class="summary-card warning">
                <span class="count">${summary.partial}</span>
                <span class="label">Részleges</span>
            </div>
            <div class="summary-card error">
                <span class="count">${summary.unsupported}</span>
                <span class="label">Nem támogatott</span>
            </div>
        `;

        document.getElementById('resultsDetails').innerHTML = this.generateDetailHTML();
        
        document.querySelectorAll('.detail-header').forEach(header => {
            header.addEventListener('click', () => {
                const content = header.nextElementSibling;
                content.classList.toggle('show');
            });
        });
    },

    calculateSummary() {
        let supported = 0, partial = 0, unsupported = 0;

        const checkStatus = (item) => {
            if (item.status === 'supported') supported++;
            else if (item.status === 'partial') partial++;
            else unsupported++;
        };

        if (this.results.php?.extensions?.required) {
            Object.values(this.results.php.extensions.required).forEach(checkStatus);
        }
        if (this.results.database) {
            Object.values(this.results.database).forEach(checkStatus);
        }
        if (this.results.features) {
            Object.values(this.results.features).forEach(f => {
                if (f.supported !== undefined) {
                    if (f.supported) supported++;
                    else unsupported++;
                }
            });
        }
        if (this.results.javascript) {
            Object.values(this.results.javascript).forEach(checkStatus);
        }

        return { supported, partial, unsupported };
    },

    generateDetailHTML() {
        return `
            <div class="detail-card">
                <div class="detail-header">
                    <span>🐘 PHP</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    <div class="result-row">
                        <span class="result-key">Verzió</span>
                        <span class="result-value">${this.results.php.version}</span>
                    </div>
                    <h4 style="margin: 12px 0 8px; color: var(--color-text-muted); font-size: 0.85rem;">Kötelező bővítmények</h4>
                    ${Object.entries(this.results.php.extensions.required).map(([ext, data]) => `
                        <div class="result-row">
                            <span class="result-key">${ext}</span>
                            <span class="badge ${data.status}">${data.loaded ? 'Telepítve' : 'Hiányzik'}</span>
                        </div>
                    `).join('')}
                    <h4 style="margin: 12px 0 8px; color: var(--color-text-muted); font-size: 0.85rem;">Opcionális bővítmények</h4>
                    ${Object.entries(this.results.php.extensions.optional).map(([ext, data]) => `
                        <div class="result-row">
                            <span class="result-key">${ext}</span>
                            <span class="badge ${data.status}">${data.loaded ? 'Telepítve' : 'Hiányzik'}</span>
                        </div>
                    `).join('')}
                    <h4 style="margin: 12px 0 8px; color: var(--color-text-muted); font-size: 0.85rem;">Konfiguráció</h4>
                    ${Object.entries(this.results.php.config).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="result-value">${value}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>🖥️ Szerver</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.server).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="result-value">${value}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>🗄️ Adatbázis</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.database).map(([db, data]) => `
                        <div class="result-row">
                            <span class="result-key">${db}</span>
                            <span class="badge ${data.status}">${data.supported ? 'Támogatott' : 'Nem támogatott'}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>📦 Node.js</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.nodejs).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="result-value">${value}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>🐍 Python</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.python).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="result-value">${value}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>⚡ Extra funkciók</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.features).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="badge ${value.supported ? 'supported' : 'unsupported'}">${value.supported ? 'Igen' : 'Nem'}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-header">
                    <span>🌐 JavaScript (Böngésző)</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content">
                    ${Object.entries(this.results.javascript).map(([key, value]) => `
                        <div class="result-row">
                            <span class="result-key">${key}</span>
                            <span class="badge ${value.status}">${value.supported ? 'Támogatott' : 'Nem támogatott'}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="detail-card recommendations-card">
                <div class="detail-header">
                    <span>💡 Javaslatok és elemzés</span>
                    <span class="detail-toggle">▼</span>
                </div>
                <div class="detail-content show">
                    <div class="score-display">
                        <div class="score-circle grade-${this.results.recommendations.overall_grade.toLowerCase()}">
                            <span class="score-grade">${this.results.recommendations.overall_grade}</span>
                            <span class="score-value">${this.results.recommendations.overall_score}</span>
                        </div>
                        <div class="score-label">Értékelés</div>
                    </div>
                    
                    ${this.results.recommendations.strengths.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title strength">✅ Erősségek</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.strengths.map(s => `<li>${s}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    
                    ${this.results.recommendations.recommended_technologies.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title tech">🔧 Ajánlott technológiák</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.recommended_technologies.map(t => `<li>${t}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    
                    ${this.results.recommendations.priorities.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title priority">🎯 Fejlesztési prioritások</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.priorities.map(p => `<li>${p}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    
                    ${this.results.recommendations.use_cases.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title usecase">💼 Ajánlott felhasználási területek</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.use_cases.map(u => `<li>${u}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    
                    ${this.results.recommendations.weaknesses.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title weakness">⚠️ Gyengeségek</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.weaknesses.map(w => `<li>${w}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                    
                    ${this.results.recommendations.warnings.length > 0 ? `
                        <div class="rec-section">
                            <h4 class="rec-title warning">🚨 Figyelmeztetések</h4>
                            <ul class="rec-list">
                                ${this.results.recommendations.warnings.map(w => `<li>${w}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
    },

    saveJson() {
        if (!this.results) {
            this.showToast('Először futtass tesztet!', 'error');
            return;
        }

        const dataStr = JSON.stringify(this.results, null, 2);
        const blob = new Blob([dataStr], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `hostcheck-${this.results.host_info.name}-${Date.now()}.json`;
        a.click();
        URL.revokeObjectURL(url);
        this.showToast('JSON fájl mentve!', 'success');
    },

    showGithubModal() {
        if (!this.results) {
            this.showToast('Először futtass tesztet!', 'error');
            return;
        }
        document.getElementById('githubModal').classList.add('show');
    },

    hideGithubModal() {
        document.getElementById('githubModal').classList.remove('show');
    },

    async uploadToGithub() {
        const token = document.getElementById('githubToken').value.trim();
        const repoName = document.getElementById('repoName').value.trim() || 'hostcheck-results';

        if (!token) {
            this.showToast('Kérlek add meg a GitHub token-t!', 'error');
            return;
        }

        const btn = document.getElementById('confirmGithub');
        btn.disabled = true;
        btn.innerHTML = '<span class="loading"></span> Feltöltés...';

        try {
            const fileName = `results/${this.results.host_info.name}-${Date.now()}.json`;
            const content = JSON.stringify(this.results, null, 2);
            const contentBase64 = btoa(unescape(encodeURIComponent(content)));

            const createRepoResponse = await fetch('https://api.github.com/user/repos', {
                method: 'POST',
                headers: {
                    'Authorization': `token ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/vnd.github.v3+json'
                },
                body: JSON.stringify({
                    name: repoName,
                    description: 'Web Hosting Compatibility Test Results - HostCheck',
                    private: false,
                    auto_init: true
                })
            });

            let repoCreated = false;
            if (createRepoResponse.ok) {
                repoCreated = true;
            } else if (createRepoResponse.status === 422) {
                const checkResponse = await fetch(`https://api.github.com/repos/${await this.getUsername(token)}/${repoName}`, {
                    headers: {
                        'Authorization': `token ${token}`,
                        'Accept': 'application/vnd.github.v3+json'
                    }
                });
                if (!checkResponse.ok) throw new Error('Repository nem hozható létre');
            } else {
                throw new Error('Hiba a repository létrehozásakor');
            }

            const username = await this.getUsername(token);
            const filePath = fileName;

            const uploadResponse = await fetch(`https://api.github.com/repos/${username}/${repoName}/contents/${filePath}`, {
                method: 'PUT',
                headers: {
                    'Authorization': `token ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/vnd.github.v3+json'
                },
                body: JSON.stringify({
                    message: `HostCheck test result for ${this.results.host_info.name}`,
                    content: contentBase64
                })
            });

            if (!uploadResponse.ok) {
                const error = await uploadResponse.json();
                throw new Error(error.message || 'Hiba a feltöltéskor');
            }

            const data = await uploadResponse.json();
            this.showToast(`Sikeresen feltöltve! ${data.content.html_url}`, 'success');
            this.hideGithubModal();

        } catch (error) {
            console.error(error);
            this.showToast('Hiba: ' + error.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Feltöltés';
        }
    },

    async getUsername(token) {
        const response = await fetch('https://api.github.com/user', {
            headers: {
                'Authorization': `token ${token}`,
                'Accept': 'application/vnd.github.v3+json'
            }
        });
        const data = await response.json();
        return data.login;
    },

    showToast(message, type = 'info') {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.className = `toast ${type} show`;
        setTimeout(() => {
            toast.classList.remove('show');
        }, 4000);
    }
};

document.addEventListener('DOMContentLoaded', () => app.init());
