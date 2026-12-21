#!/usr/bin/env bash
# Prepares a fresh Ubuntu EC2 server and starts the app on port 80.
# Run it on the server, from the project folder:   bash deploy/ec2-setup.sh
# Safe to run again, for example after `git pull`.
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== 1/4 Swap file (building the images needs more memory than small instances have)"
if [ "$(swapon --show --noheadings | wc -l)" -eq 0 ]; then
  sudo fallocate -l 4G /swapfile
  sudo chmod 600 /swapfile
  sudo mkswap /swapfile
  sudo swapon /swapfile
  echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

echo "== 2/4 Docker Engine and Compose (official Docker repository)"
if ! command -v docker >/dev/null; then
  sudo apt-get update
  sudo apt-get install -y ca-certificates curl
  sudo install -m 0755 -d /etc/apt/keyrings
  sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
  sudo chmod a+r /etc/apt/keyrings/docker.asc
  . /etc/os-release
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $VERSION_CODENAME stable" |
    sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
  sudo apt-get update
  sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
  sudo usermod -aG docker "$USER"   # works from the next login; this script uses sudo until then
fi

echo "== 3/4 Settings"
token=$(curl -fsS -m 3 -X PUT http://169.254.169.254/latest/api/token -H "X-aws-ec2-metadata-token-ttl-seconds: 60" || true)
ip=$(curl -fsS -m 3 -H "X-aws-ec2-metadata-token: $token" http://169.254.169.254/latest/meta-data/public-ipv4 || true)
if [ ! -f .env ]; then
  printf 'WEB_PORT=80\nAPI_PORT=8081\nCORS_ALLOWED_ORIGINS=http://%s\n' "${ip:-localhost}" > .env
fi
cat .env

echo "== 4/4 Build and start"
# One image at a time keeps the memory use low.
for service in ml-service backend frontend; do sudo docker compose build "$service"; done
sudo docker compose up -d --wait
sudo docker compose ps
curl -fsS -o /dev/null http://localhost/ && echo "The app answers on http://${ip:-<public-ip>}/"
