# Tools for Paymenter

Fifteen Minecraft tools on your own shop, each with a page that search engines find, and what your customers make goes straight onto their server. Part of Bloxent, by Zrzur.

<!-- cover -->
![Tools for Paymenter: fifteen minecraft tools on your own site](art/cover.png)
<!-- /cover -->

## For the server

- **MOTD editor.** Two lines with colours, gradients and styles, seen in the letters of the game while you type. For server.properties or as MiniMessage.
- **Gradient text** for names, ranks and messages, in the five ways plugins want it.
- **Server icon.** Drop any picture and get a server-icon.png of 64 by 64 dots.
- **Resource pack.** Says whether the pack is packed the right way, works out its SHA-1 and writes the lines for the server. The file never leaves the browser.
- **Server check** for Java and Bedrock: is it up, who plays, which version, and how it looks in the list.
- **Memory finder.** Who plays, with what, and how much memory that needs. Next to it stands the product of your shop that fits.
- **Start command** for Java, tuned or plain.

## For the game

- **Material calculator.** Choose what you want to build and see everything that has to be gathered, from the real recipes. What is left over from one thing is used for the next.
- **Enchantment command** that offers only what fits together, for the version of the server.
- **Recipe maker.** Lay your own recipe into the grid and save it as a data pack. Six kinds, from the crafting table to the campfire.
- **Banner maker** with every pattern, also as a shield.
- **Fireworks** with shape, colours, trail and twinkle, and they burst on the page before you copy them.
- **Player and UUID**, with the skin from both sides. **Nether calculator. Ticks and time.**

## What nobody else has

- **Onto the server with one press.** With [Bridge](https://github.com/bloxent/paymenter-bridge), a signed-in customer puts the MOTD, icon, resource pack or recipe on the own server, and sends the command to the game. The page says what will change and asks first. Nothing else in the file is touched.
- **The game comes from its maker.** Your shop fetches the newest version from Mojang by itself and makes its items, recipes, enchantments and patterns out of it, with the names in seven languages. A new version of the game is there within a week, without an update from us.
- **A link to everything.** What somebody made fits into a link. Nothing of it is stored in your shop.

## For you

- Close tools, put them in order, and say which product the memory finder may recommend.
- See how often each tool is opened, used and put on a server. Only counted: no names, no addresses, no cookies.
- Every tool has its own title, description, question with answer and structured data, so search engines and assistants can quote it.

Everything is in English, Arabic, German, French, Spanish, Russian and Chinese.

<!-- pictures -->
## In pictures

### Fifteen tools, a page each

Every one is found by search engines on its own, and stands in your menu.

![The page with all fifteen tools](art/tools.webp)

### The MOTD, as players see it

In the letters of the game, and with one press on the own server.

![The MOTD editor with the entry of the server list and the button that puts it on the server](art/motd.webp)

### Banners, seen at once

Every pattern in every colour, also as a shield.

![The banner maker with its patterns and the finished banner](art/banner.webp)

### What you have to gather

Worked out from the real recipes, with leftovers used again.

![The material calculator with a list of what to gather](art/materials.webp)

### Only what fits together

The command is right for the version of the server.

![The enchantment tool with an item, its enchantments and the command](art/enchant.webp)

### Recipes of your own

Lay them into the grid and save a data pack. No mod needed.

![The recipe maker with a filled grid and what comes out](art/recipe.webp)

### How much memory, and which product

The answer names the smallest product of your shop that is enough.

![The memory finder with its answer and a product of the shop](art/memory.webp)

### Open, closed, in your order

Four tabs: tools, what they recommend, numbers and the data of the game.

![The list of tools in the admin area](art/order.webp)

### How often they are used

Counted without knowing anybody.

![The numbers of every tool](art/numbers.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install tools` on the command line. By hand:
<!-- /way -->

1. Put the folder `BloxentTools` into `extensions/Others` of your Paymenter.
2. Admin area, **Extensions**, install **Tools**.
3. **Tools** in the menu of the admin area: close what you do not want and look at what the memory finder recommends.

The data of the game is fetched in the background, which takes about a minute. Until then the tools without items already work.

## Good to know

- The fetch loads about 45 MB from Mojang and keeps about 2 MB in `storage/app/bxtools` of your shop. No picture of the game is part of this extension. You can switch it off: then the material, enchantment, recipe, banner and MOTD tools wait, and the others go on.
- The server check asks only public addresses and ports from 1024 up, never your own network, and one visitor can ask only a few times a minute.
- Commands go to the server only as `/give` for one named player. It is not a console by another door.
- Names and UUIDs are asked at Mojang from your shop, so the visitor's address does not go there.
- Not an official Minecraft product. Not approved by or associated with Mojang or Microsoft.

## Tried, and not tried

- Tried with Paymenter 1.6.3, PHP 8.3 and Minecraft 26.4.1, in Chrome on a computer and in the width of a phone, dark and light, and in Arabic from right to left.
- Tried on a real Pterodactyl panel 2.0.0: MOTD, icon, resource pack and recipe were written to a server and read back, and a command arrived.
- Recipes were compared, field by field, with the recipes inside Minecraft 1.20.4, 1.21.4 and 26.4.1.
- Not tried: typing the commands for enchantments, banners and fireworks into a running game, and loading the recipe pack there. They are written after the format of each version. If one is refused, tell us the version and the line.
- Not tried: Firefox and Safari.

## Tests

`node tests/logic.mjs` checks the tools without a browser. `bash tests/run.sh <container of the shop>` runs in a real Paymenter and rolls everything back. `tests/live.php` writes to an empty test server through Bridge. `tests/game.sh` puts everything the tools write into a real game server, which needs a server folder whose owner has agreed to the EULA of Minecraft.

Bloxent by Zrzur. See `LICENSE`.
