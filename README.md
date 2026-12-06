<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Súgó / ToDo

A Súgó A programról lapja tartalmazza a használati útmutatót. A ToDo lapon minden bejelentkezett felhasználó, szerepkörtől függetlenül, közös fejlesztési feladatot hozhat létre és szerkeszthet. A feladat leírása és állapota (még nem kezdődött el, folyamatban, befejezve) az adatbázisban marad. A használathoz futtatni kell az új adatbázis-migrációt.

## Szerszámjavítás

A Karbantartás oldalon a koordinátor figyelmeztetett vagy hibás szerszámra javítást rendelhet el, 1–5 közötti sürgősséggel (1 a legsürgősebb), a szerszámjavító vagy a termelési karbantartó csapatnak. A programozók és a kijelölt csapat alkalmazáson belüli értesítést kapnak. Az adminisztrátor az adminfelület Felhasználók menüjében hozhat létre felhasználókat és rendelheti hozzájuk az új szerepköröket.

A kijelölt csapat elindítja a munkát, majd rögzíti az elvégzett javítást és a ráfordított időt. A felszerelés utáni próba és minőségellenőrzés közös eredményét a koordinátor, operátor, karbantartó vagy minőségellenőr rögzíti. Sikertelen eredménynél a koordinátor visszaküldheti a kérelmet, akár másik csapatnak. Az összes kérelem és javítási próbálkozás a szerszám javítási naplójában marad.

A gép részleteinél a felszerelt szerszám „Javítási napló” gombjával megtekinthetők az adott szerszám korábbi javításai.

A javítás elrendelése leállítja a szerszámhoz kapcsolódó termelést. A szerszám csak akkor lesz újra aktív, ha minden nyitott javítás sikeres ellenőrzéssel lezárult, és azóta nem jelentettek újabb, még kérelmezésre váró hibát. A rendszer a meglévő termelési feltételek szerint oldja fel az automatikus leállítást. A használathoz futtatni kell az új adatbázis-migrációt a szokásos telepítési folyamat részeként.

## Gépnapló és gépjavítás

A termelési protokollban újonnan rögzített géphibák és figyelmeztetések automatikusan megjelennek a gépnapló Figyelmeztetések lapján. A koordinátor bejelentésenként dönthet úgy, hogy nem szükséges javítás, vagy sürgősség megadásával a javító-, illetve karbantartó csapathoz rendelheti a feladatot. A kijelölt csapat rögzíti a munkát; a javítás lezárásához próba és minőségellenőrzés szükséges. Sikertelen próbát a koordinátor visszaküldhet javításra. A bejelentések és javítási előzmények a gépnaplóban maradnak.

A javítás idejére a gép leáll. Más nyitott bejelentés vagy korábban fennálló gépállapot nem szűnik meg egy javítás lezárásával. A termelés csak a meglévő feltételek teljesülésekor indul újra. A funkció használata előtt futtatni kell az új adatbázis-migrációt.

## Szükségbejelentések

Az operátor és a karbantartó szükségbejelentést küldhet leírással, opcionális cikkszámmal, darabszámmal és legfeljebb öt képpel. A koordinátor ellenőrzi és szükség szerint módosítja, majd továbbítja a managernek; a koordinátor saját bejelentése közvetlenül a managerhez kerül. A manager módosíthatja és jóváhagyhatja a bejelentést, vagy indoklással visszaküldheti a koordinátornak. Jóváhagyás után a beszerző megjelölheti megrendeltnek, majd beszerzettnek. A változtatások előzményei és az alkalmazáson belüli értesítések követik a folyamatot.

A bejelentésben kötelező megadni, hogy géphez, szerszámhoz vagy általában az üzem részére szükséges a tétel; az első két esetben a megfelelő gépet vagy szerszámot is ki kell választani. A koordinátor megadhatja a beszerzés helyét, amelyet az adminisztrátor, a manager vagy jóváhagyás után a beszerző módosíthat. A kártyák színe a folyamat állapotát jelzi. A korábbi bejelentéseknél a cél a következő szerkesztésig nincs megadva.

A Szükségbejelentések menü Alkatrészek és Külsős cég almenüt tartalmaz. A külsős céges munkát az operátor a meghibásodott gép, periféria vagy egyéb üzemi berendezés megadásával jelenti; koordinátor értesítést kap, ellenőrzi és továbbítja a managernek. A manager a megbeszélt feladatot folyamatban lévőre állítja, majd a koordinátor rögzíti a megoldást, a szerelő érkezésének dátumát és a külsős szakember ráfordított idejét. A lezárt munkák dátumtartomány és cég szerint szűrhetők, a kimutatás a hibát, megoldást és ráfordított időt is összesíti. A választható cégek a Teleglob és az Eurato, más cég neve kézzel is megadható. A használat előtt az új adatbázis-migrációkat is futtatni kell.

Ha a koordinátor az Alkatrészek vagy a Külsős cég almenüből továbbít egy kérést, a manager a `PAPIRUS_MANAGER_EMAIL` címre e-mailt kap a kérő, a gép/berendezés és az indok adataival. A tényleges küldéshez működő Laravel levelezési konfiguráció szükséges.

A manager címét a szerver `.env` fájljában is meg kell adni. Ha az e-mail nem küldhető el, a kérés és az alkalmazáson belüli értesítés megmarad, a felület figyelmeztet, a hiba pedig a naplóba kerül. A küldés nem próbálkozik újra automatikusan; a managert ilyenkor külön értesíteni kell. Gmail SMTP-kapcsolat időtúllépésekor ellenőrizni kell a szerver kimenő kapcsolatát az `smtp.gmail.com` 587-es portjára.

A manager az üzemi felületen adminisztrátori jogosultságokkal rendelkezik, de az adminfelülethez nem fér hozzá és különleges engedélyről nem dönthet. Az új szerepköröket az adminisztrátor a felhasználókezelésben is kiválaszthatja. A használathoz futtatni kell az új adatbázis-migrációt.

## Üzemi karbantartások

A Karbantartások menü Üzemi karbantartások lapján a koordinátor, adminisztrátor vagy manager egyszeri, heti, havi, féléves és éves tervet hozhat létre, az első esedékesség és egy felelős vagy több, sorrendben rotáló operátor, koordinátor és karbantartó megadásával. A kiosztott személy értesítést kap, és a feladatnál rögzítheti a kezdést, befejezést és az elvégzett munkát. A dátumok és a korábbi feladatok megmaradnak. A módosítás új ütemezést és rotációt indít; a módosítás vagy törlés a már létrejött, nyitott feladatokat sem változtatja meg.

Az ismétlések az első esedékességhez igazodnak; a hónap utolsó napjaira eső feladatok rövidebb hónapban a hónap utolsó napján esedékesek. Az elmaradt időszakok külön feladatként megmaradnak. A gép- és szerszámkarbantartás almenük egyelőre üresek.

A használathoz futtatni kell az adatbázis-migrációkat. Az automatikus kiosztáshoz a Laravel ütemezőjét percenként kell futtatni (`php artisan schedule:run`); a `maintenance:generate-facility` parancs az esedékes feladatokat hozza létre, és az üzemi karbantartási oldal megnyitása is pótolja az elmaradt kiosztásokat.

## Termelésben használt színek

A Termelés / Színek lap a ténylegesen futó gépek színeit mutatja, és hordós vagy nem hordós tárolás szerint szűrhető. A szüneteltetett, szerelés alatti és még el nem indított rendelések nem számítanak használatnak. A rendelésen megadott szín az irányadó; ha ott nincs szín, a termék színét használja a rendszer. Az `in_use` mezőt a termelési állapotok alapján a rendszer kezeli; az `in_barrel` mező a Filament színadatlapján állítható. A használathoz futtatni kell az új adatbázis-migrációt.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
