#!/usr/bin/env bash
# tests/game.sh <folder of a server that has run once> <java image> <what logic.mjs wrote with OUT> [port]: puts everything the tools write into a chest of a real server and loads the recipes. Works on a copy of the folder.
export MSYS_NO_PATHCONV=1; from=$1; image=$2; says=$3; port=${4:-0}; d=$(mktemp -d); name=bxtools-game-$RANDOM
cp -r "$from"/{server.jar,eula.txt} "$d/"; for x in cache libraries versions .fabric; do [ -e "$from/$x" ] && cp -r "$from/$x" "$d/"; done
node -e "
const fs = require('fs'), path = require('path'), [d, says] = process.argv.slice(1), s = JSON.parse(fs.readFileSync(says)), pack = d + '/world/datapacks/own';
for (const [f, t] of Object.entries(s.packs)) { fs.mkdirSync(path.dirname(pack + '/' + f), { recursive: true }); fs.writeFileSync(pack + '/' + f, t); }
fs.writeFileSync(d + '/server.properties', 'online-mode=false\nlevel-type=minecraft\\\\:flat\nview-distance=3\nsimulation-distance=3\nspawn-protection=0\nmax-players=5\nsync-chunk-writes=false\n' + s.motd + '\n');
fs.writeFileSync(d + '/say.txt', ['forceload add 0 0', 'setblock 0 90 0 minecraft:chest', ...s.items.map((i, n) => 'item replace block 0 90 0 container.' + n + ' with ' + i), ...Object.keys(s.packs).filter((k) => k.endsWith('.json')).map((k) => 'recipe give @a shop:' + path.basename(k, '.json')), 'datapack list enabled', 'data get block 0 90 0 Items[0]', ''].join('\n'));
" "$d" "$says"
docker run --rm -d -i --name $name --memory 2g --cpus 2 -p 127.0.0.1:$port:25565 -v "$d:/home/container" -w /home/container --entrypoint sh "$image" -c 'mkfifo /tmp/in; (java -Xmx1200M -jar server.jar nogui < /tmp/in > /tmp/log 2>&1 &) ; exec 3>/tmp/in; for i in $(seq 100); do grep -q "Done (" /tmp/log && break; sleep 1; done; sleep 2; while read -r l; do echo "$l" >&3; sleep .05; done < say.txt; sleep 2; touch /tmp/ready; sleep 45' >/dev/null
for i in $(seq 110); do docker exec $name test -e /tmp/ready 2>/dev/null && break; sleep 1; done
[ -n "$SEE" ] && docker exec $name sh -c "tail -5 /tmp/log; ls /tmp; wc -l say.txt" ; docker ps -a --filter name=$name --format "{{.Status}}" >&2
log=$(docker exec $name cat /tmp/log); [ -n "$AFTER" ] && eval "$AFTER"; docker rm -f $name >/dev/null; want=$(node -p "JSON.parse(require('fs').readFileSync('$says')).items.length")
put=$(echo "$log" | grep -c "Replaced a slot"); echo "$(ls "$from/versions"): $put of $want things in the chest"; echo "$log" | grep -iE "<--|incorrect|unknown|expected|malformed|couldn.t|failed to|error|parsing" | cut -c1-260 | head -${LINES_:-12}; echo "$log" | grep -E "data packs? enabled|following block" | cut -c1-240; rm -rf "$d"; [ "$put" = "$want" ]
