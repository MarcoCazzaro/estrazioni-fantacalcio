Create a new Laravel application in Italian with VueJs stack, no Auth stack, since it's a SPA utility. Use standard Laravel commands to create the application, and use Github-CLI to store the code (use standard Laravel command to init the repo).
The application name is "Estrazioni fantacalcio" and the domain will be "https://estrazioni-fantacalcio.snappysnail.io".
The purpose of this application is to randomly extract a specific number of fantasy players from each team, following a specific pattern.
This application accepts as input a XLSX file, which contains the data we must process. This data comes from a fantasy football game called "Fantacalcio".
The spreadsheet has just 1 sheet and it contains the data for the teams.
The teams have 25 fantasy players each, always. The layout of the sheet is made with blocks of data, in 2 blocks of columns, and each team block is separated from the others with an empty column at the right hand side and an empty row at the bottom.
The first 4 rows of the sheet contain some generic data.
The first row of the block for a team contains the team name, the second row contains the headings for the team table (Ruolo, Calciatore, Squadra, Costo).

***Ruolo
The role (ruolo) can be: P (portiere), D (difensore), C (Centrocampista), A (Attaccante). A team must always have 3 goalkeepers (portieri), 8 defenders (difensori), 8 midfielders (centrocampisti) and 6 forwards (attaccanti).

***Calciatore
This column contains the fantasy player name. If the name of the player contains an asterisk, that player must be removed by force and must not be accounted for the random pull.

***Squadra
This column contains the football team of the fantasy player, so just ignore it.

***Costo
Since we are not able to account for the player actual valuation, just ignore this column.

---------
**Page layout
Initially the page will have a title, a brief explanation of what it does and how to interact with it, a grouped form control with an labelled input text and a submit button.
The user submits the XLSX file via form, then the system processes the contained data and analyses if the data is valid, with the structure we just described (I'll show you a CSV example of 8 teams later on).
If the data is not valid, show a warning with an explanation.
If the data is valid, show the data of the generic header first, then the list of all the teams with all the fantasy players. If there are 8 teams, show 8 tables with the name of each team before the table.
Finally, show another form that allows the user to select how many players to pull, for each type of player, so we will have 4 combo boxes: 
P (min: 0, max: 3, default: 0)
D (min:0, max: 8, default: 2)
C (min:0, max: 8, default: 2)
A (min:0, max: 6, default: 1)
and a submit button called "Estrai".
Once the button is pressed, for each team start an animation by highlighting the extracted rows. Remember: the rows that contains an asterisk must be ignored, and will be pulled by force at the end.
The final result will be that for each team, a specific number of rows will be highlighted.

**Sample data
Rose lega I Lecca Fuga,,,,,,,,
https://leghe.fantacalcio.it/i-lecca-fuga,,,,,,,,
* Calciatori non più in campionato - Data download 03/02/2026,,,,,,,,

Zero tituli,,,,,Fair Play Finanziario,,,
Ruolo,Calciatore,Squadra,Costo,,Ruolo,Calciatore,Squadra,Costo
P,Gollini,Rom,1,,P,Terracciano,Mil,1
P,Svilar,Rom,5,,P,Maignan,Mil,11
P,Vasquez D.,Rom,1,,P,Torriani,Mil,1
D,Bastoni,Int,7,,D,Bianchetti,Cre,1
D,Lazaro,Tor,3,,D,Zortea,Bol,2
D,Bellanova,Ata,7,,D,Tomori,Mil,1
D,De Winter,Mil,1,,D,Vojvoda,Com,5
D,Beukema,Nap,1,,D,Tavares N.,Laz,5
D,Kelly L.,Juv,1,,D,Olivera,Nap,1
D,Ramon,Com,1,,D,Gaspar K.,Lec,1
D,Joao Mario,Bol,3,,D,Delprato,Par,3
C,Odgaard,Bol,21,,C,Politano,Nap,22
C,Sohm,Bol,6,,C,El Shaarawy,Rom,3
C,Zalewski,Ata,5,,C,Rabiot,Mil,21
C,Volpato,Sas,1,,C,Saelemaekers,Mil,7
C,Casadei,Tor,7,,C,Da Cunha,Com,11
C,Tete Morente *,Lec,3,,C,Konè M.,Rom,3
C,Bernabè,Par,3,,C,Rowe,Bol,11
C,Atta,Udi,3,,C,Miller L.,Udi,1
A,Scamacca,Ata,45,,A,Piccoli,Fio,2
A,Thuram,Int,109,,A,Leao,Mil,101
A,Laurientè,Sas,12,,A,Lookman *,Ata,51
A,Douvikas,Com,6,,A,Nzola,Sas,3
A,Esposito F.P.,Int,1,,A,Openda,Juv,31
A,Kuhn,Com,3,,A,Gimenez,Mil,1
Crediti Residui: 44,,,,,Crediti Residui: 0,,,

RickyBomber 2019 FC,,,,,La squadra del formaggio ,,,
Ruolo,Calciatore,Squadra,Costo,,Ruolo,Calciatore,Squadra,Costo
P,Vigorito,Com,1,,P,Di Gennaro,Int,1
P,Butez,Com,1,,P,Sommer,Int,5
P,Cavlina,Com,1,,P,Martinez Jo.,Int,1
D,Pezzella Giu.,Cre,1,,D,Biraghi,Tor,10
D,Mancini,Rom,10,,D,Dimarco,Int,8
D,Buongiorno,Nap,34,,D,Marusic,Laz,10
D,Kalulu,Juv,15,,D,Di Lorenzo,Nap,3
D,Estupinan,Mil,12,,D,Cambiaso,Juv,7
D,Valle,Com,6,,D,Carlos Augusto,Int,10
D,Vitik,Bol,2,,D,Hien,Ata,2
D,Floriani Mussolini,Cre,2,,D,Solet,Udi,4
C,Locatelli,Juv,5,,C,Mkhitaryan,Int,10
C,Calhanoglu,Int,12,,C,Bailey *,Rom,8
C,Zaniolo,Udi,1,,C,Thuram K.,Juv,15
C,Frattesi,Int,8,,C,Koopmeiners,Juv,5
C,Guendouzi *,Laz,10,,C,Ederson D.S.,Ata,15
C,Musah,Ata,5,,C,Folorunsho,Cag,5
C,Zhegrova,Juv,2,,C,Conceicao,Juv,15
C,Gudmundsson A.,Fio,55,,C,Jashari,Mil,10
A,Vardy,Cre,7,,A,Zapata D.,Tor,10
A,Martinez L.,Int,41,,A,Dzeko *,Fio,10
A,Davis K.,Udi,3,,A,Immobile *,Bol,5
A,Yildiz,Juv,55,,A,Lukaku,Nap,30
A,Pellegrino M.,Par,10,,A,David,Juv,80
A,Rodriguez Je.,Com,1,,A,Dovbyk,Rom,15
Crediti Residui: 0,,,,,Crediti Residui: 6,,,

"AS PRO SECCO, SE SECCO",,,,,Strunz Modulo Offensivo,,,
Ruolo,Calciatore,Squadra,Costo,,Ruolo,Calciatore,Squadra,Costo
P,Meret,Nap,8,,P,Sportiello,Ata,1
P,Milinkovic-Savic V.,Nap,1,,P,Rossi F.,Ata,1
P,Contini,Nap,1,,P,Carnesecchi,Ata,1
D,Acerbi,Int,10,,D,Zappacosta,Ata,5
D,Martin,Gen,3,,D,Mina,Cag,1
D,Pavlovic,Mil,2,,D,Ranieri L.,Fio,1
D,Terracciano F.,Cre,1,,D,Gabbia,Mil,1
D,Valeri,Par,2,,D,Scalvini,Ata,1
D,Ahanor,Ata,2,,D,Gatti,Juv,1
D,Angori,Pis,3,,D,Gila,Laz,1
D,Wesley,Rom,4,,D,Doig,Sas,1
C,Pasalic,Ata,9,,C,De Bruyne,Nap,55
C,Orsolini,Bol,39,,C,Modric,Mil,31
C,Pulisic,Mil,57,,C,Lobotka,Nap,1
C,Maldini,Laz,9,,C,Fofana Y.,Mil,3
C,Tramoni M.,Pis,3,,C,Samardzic,Ata,1
C,Oristanio,Par,3,,C,Ferguson,Bol,3
C,Gronbaek *,Gen,1,,C,Collocolo,Cre,1
C,Sucic P.,Int,9,,C,Vandeputte,Cre,1
A,Kean,Fio,98,,A,Sanabria,Cre,1
A,Vlahovic,Juv,3,,A,Dia,Laz,60
A,Esposito Se.,Cag,1,,A,Hojlund,Nap,77
A,Castellanos *,Laz,24,,A,Lucca *,Nap,23
A,Diao,Com,5,,A,Ferguson E.,Rom,27
A,Lang *,Nap,2,,A,Camarda,Lec,1
Crediti Residui: 0,,,,,Crediti Residui: 0,,,

Quelli della zia,,,,,Calcio Scommesse,,,
Ruolo,Calciatore,Squadra,Costo,,Ruolo,Calciatore,Squadra,Costo
P,Lezzerini,Fio,1,,P,Perin,Juv,1
P,De Gea,Fio,15,,P,Pinsoglio,Juv,1
P,Martinelli T. *,Fio,1,,P,Di Gregorio,Juv,36
D,Luperto,Cre,1,,D,Cuadrado,Pis,3
D,Djimsiti,Ata,1,,D,Gosens,Fio,5
D,Akanji,Int,1,,D,Bremer,Juv,15
D,Dumfries,Int,27,,D,Rrahmani,Nap,4
D,Vasquez,Gen,2,,D,Gallo,Lec,3
D,Baschirotto,Cre,2,,D,Angelino,Rom,11
D,Dodò,Fio,2,,D,Zemura,Udi,3
D,Lucumì,Bol,1,,D,Comuzzo,Fio,5
C,De Roon,Ata,2,,C,Zaccagni,Laz,35
C,Cristante,Rom,1,,C,Zambo Anguissa,Nap,1
C,Freuler,Bol,10,,C,Pobega,Bol,1
C,Barella,Int,2,,C,Vlasic,Tor,1
C,Mandragora,Fio,5,,C,Zerbin,Cre,1
C,Loftus-Cheek,Mil,2,,C,Carboni V. *,Gen,3
C,McTominay,Nap,65,,C,Isaksen,Laz,3
C,Fabbian,Fio,1,,C,Paz N.,Com,70
A,Dybala,Rom,10,,A,Morata,Com,15
A,Berardi,Sas,75,,A,Cutrone *,Par,3
A,Pinamonti,Sas,10,,A,Soulè,Rom,26
A,Nkunku,Mil,28,,A,De Ketelaere,Ata,5
A,Adams C.,Tor,1,,A,Krstovic,Ata,16
A,Bonny,Int,8,,A,Castro S.,Bol,1
Crediti Residui: 27,,,,,Crediti Residui: 32,,,
