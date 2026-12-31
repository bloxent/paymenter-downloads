# Downloads for Paymenter

Sell files, keys and licenses for your own programs. By Bloxent, part of Zrzur.

<!-- cover -->
![Downloads for Paymenter: files and keys for people who bought them](art/cover.png)
<!-- /cover -->

- **Files with versions.** Maps, packs, plugins, tools. People see what is new, load the version they need and can check it with its SHA-256.
- **For whom.** You choose the products a file comes with, whether new versions are included for good or for so many days, and whether it stays after the service ends.
- **Keys from a list.** Put in one key on each line. Everybody gets one for each piece they bought, at the moment they pay. Runs a list out, the menu tells you, and who waited gets theirs as soon as you put in more.
- **Licenses we make**, for so many machines at once. Your program asks the shop, and the answer is signed: nobody in between can say yes in your name.
- **Letters** when something is ready and, if you send them, when there is a new version.
- Keys are unreadable in the database. A page shows a key only when its owner opens it.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Files and keys for buyers

The newest version, all older ones, and the keys that belong to them.

![The downloads of a customer](art/page.webp)

### Files with versions

Each file knows which products it comes with. Buyers hear of a new version.

![The list of files](art/files.webp)

### Two kinds of keys

From a list you bring, or made by the shop and checked by your program.

![The kinds of keys](art/sets.webp)

### See every key

Who has it, on how many machines it runs, and one press to block it.

![The list of keys](art/keys.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install downloads` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentDownloads`.
2. Turn on **Downloads**.
3. In the admin menu under *Downloads*, make a file and put in a first version, or make a kind of key.

Large files: put them into `storage/app/bxdownloads/in` and choose them in the form. How much the browser may send is a matter of your server, and the form tells you.

Tried with Paymenter 1.6.3.

## Ask about a license

`POST /api/licenses/check` with `key`, `machine` (anything that stays the same on one computer), and if you like `name` and `nonce`. With `leave: true` the machine gives its place back.

The answer has two parts, `body` and `signature`. Check the signature first, with the public key that stands above the list of keys, and only then read the body:

```php
$answer = json_decode($response, true);
$good = sodium_crypto_sign_verify_detached(base64_decode($answer['signature']), $answer['body'], base64_decode($publicKey));
$body = $good ? json_decode($answer['body'], true) : null;
// Your own nonce must come back, or somebody sends you an old answer.
$may = $body && $body['valid'] && $body['nonce'] === $nonce;
```

`reason` is one of `unknown`, `blocked`, `ended`, `full`, `no_machine` and `left`. Let your program go on for some days when the shop cannot be reached: a shop that is down should not stop your customers.

## Good to know

- A service that is suspended has no downloads and its licenses say no. When it goes on, everything is back, with the same keys.
- What was never paid, or was paid back, is not kept after the end.
- A key from a list belongs to somebody else's shop or game. Blocking it here does not stop it there.
- We keep no names of computers unless your program sends one, only what tells two of them apart.
- When Bloxent Guard is there too, the keys go into the file of a customer as a list without the keys themselves, and are blocked with the account.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
