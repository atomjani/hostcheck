# HostCheck - Web Hosting Kompatibilitás Tesztelő

Egy böngészőben futtatható eszköz, amivel letesztelheted, hogy egy webtárhely milyen technológiákat támogat és milyen mértékben.

## Funkciók

- **PHP tesztelés**: Verzió, kötelező és opcionális bővítmények, konfiguráció
- **Szerver környezet**: Apache/Nginx/LiteSpeed detektálás, útvonalak
- **Adatbázis támogatás**: MySQL, PostgreSQL, SQLite
- **Node.js**: Verzió és npm elérhetőség
- **Python**: Verzió és pip elérhetőség
- **Extra funkciók**: HTTPS, GZIP, HTTP/2, Cron, Email
- **Böngésző API-k**: LocalStorage, WebSocket, Service Worker, stb.
- **Eredmény mentés**: JSON fájl letöltés
- **GitHub feltöltés**: Eredmények feltöltése új vagy meglévő repository-ba

## Használat

1. Töltsd fel a fájlokat a webtárhelyre
2. Nyisd meg az `index.html` fájlt böngészőben
3. Add meg a tárhely nevét (kötelező)
4. Kattints a "Tesztek futtatása" gombra
5. Tekintsd meg az eredményeket
6. Mentés JSON-ként vagy töltsd fel GitHub-ra

## Feltöltés GitHub-ra

1. Hozz létre egy [Personal Access Token](https://github.com/settings/tokens)-t (repo joggal)
2. A tesztelés után kattints a "GitHub feltöltés" gombra
3. Add meg a token-t és a repository nevet
4. Az eredmények automatikusan feltöltődnek

## Technikai követelmények

- PHP 7.4+
- Böngésző: Modern böngésző (Chrome, Firefox, Safari, Edge)

## Fájlszerkezet

```
hostcheck/
├── index.html         # Főoldal
├── api/
│   └── test.php       # Teszt API
├── css/
│   └── style.css      # Stílusok
├── js/
│   └── app.js         # Frontend logika
└── README.md
```

## License

MIT
