# Pelmeeni Pataljon

Pelmeeni Pataljon on eestikeelse mängurikogukonna veebileht. Lehel saab tutvustada kogukonda, jagada üritusi ja YouTube’i videoid ning hallata avalehe sisu adminipaneelist.

## Võimalused

- **Avalehe ehitaja:** lisa, muuda, peida, järjestä ja kustuta sisuplokke.
- **Ruudustikud:** loo kuni nelja veeru ja nelja reaga ruudustikke.
- **Pildid:** laadi avalehe ja ruudustiku lahtrite pildid üles arvutist.
- **Üritused:** halda kogukonna sündmusi adminipaneelis.
- **YouTube:** lisa live’e ja salvestusi.
- **Galerii:** laadi pilte üles ja halda galeriikirjeid.
- **Välimus:** muuda värve ja logo.
- **Adminipaneel:** halda saidi sisu parooliga kaitstud alal.

Avalehe ehitaja saab adminipaneelis välja lülitada. Sel juhul kuvatakse vana avaleht.

## Tehnoloogiad

- PHP
- HTML ja CSS
- JavaScript
- JSON andmete salvestamiseks

Projekt ei vaja andmebaasi.

## Projekti struktuur

```text
.
├── admin/                 # Adminipaneel
│   └── homepage.php       # Avalehe ehitaja
├── assets/                # CSS, JavaScript ja muud staatilised failid
├── includes/              # Ühised PHP-failid ja abifunktsioonid
├── storage/
│   └── content.json       # Saidi sisu
├── theme/
│   └── config.json        # Välimuse seaded
├── uploads/
│   └── homepage/          # Avalehe üles laaditud pildid
├── config.php             # Kohalik konfiguratsioon; ei kuulu GitHubi
├── index.php              # Avaleht
└── README.md
```

GitHubis olev versioon ei pruugi sisaldada kõiki hiljem serveris või kohalikus projektis tehtud muudatusi.

## Paigaldamine

1. Klooni hoidla:

   ```bash
   git clone https://github.com/romsuu/cms.git
   ```

2. Paigalda projekt PHP-d toetavasse veebiserverisse.

3. Loo serveris projektile sobiv `config.php`. Ära lisa päris konfiguratsioonifaili ega administraatori parooli hoidlasse.

4. Veendu, et saidi sisufail ning üleslaadimise ja teemaseadete kaustad on serveri jaoks vajaduse korral kirjutatavad.

5. Ava veebileht ja liigu adminipaneeli aadressile `/admin/`.

Täpne konfiguratsioon sõltub serverikeskkonnast ja kasutatavast projekti versioonist.

## Avalehe ehitaja

Adminipaneeli avalehe ehitajas saab lisada järgmisi plokke:

- pealkiri;
- tekst;
- pilt;
- nupp;
- üritused;
- ruudustik.

Ruudustiku iga lahter võib sisaldada pealkirja, teksti, pilti, pildi kirjeldust ning nuppu. Ruudustiku suuruse vähendamisel jäävad peidetud lahtrite andmed alles.

Pildi eemaldamine lahtrist eemaldab viite sisust, kuid ei kustuta automaatselt serveris olevat pildifaili.

## Piltide üleslaadimine

Avalehe piltide toetatud vormingud on **JPG, PNG ja WebP**. Rakenduse piirang on kuni **5 MiB faili kohta**; server võib kehtestada väiksema piirangu.

Mitme pildi korraga üleslaadimist võivad piirata PHP seaded, sealhulgas `post_max_size`, `upload_max_filesize` ja `max_file_uploads`.

## Varundamine

Enne uuendamist või suuremaid muudatusi tee varukoopia vähemalt järgmistest:

- `storage/content.json`;
- `theme/config.json`;
- üles laaditud pildid;
- serveri konfiguratsioonifailid.

Hoia päris konfiguratsioonifailid ja muud tundlikud andmed GitHubi hoidlast väljas.

## Hoidla

[github.com/romsuu/cms](https://github.com/romsuu/cms)
