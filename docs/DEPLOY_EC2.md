# Deploying on AWS EC2

Everything below happens in your own AWS account. A running server can cost money, so read the last section too.

## 1. Create the server

AWS Console, EC2, **Launch instance**:

| Setting | Value |
|---|---|
| Name | `nids-capstone` |
| Image | Ubuntu Server LTS, 64-bit (x86) |
| Instance type | One marked "Free tier eligible" with 2 GB of memory or more if there is one. The setup script adds a 4 GB swap file for smaller ones. |
| Key pair | Create a new one, type RSA, format `.pem`. Keep the file private and never commit it. |
| Storage | 25 GB, gp3 |

Security group, inbound rules:

| Type | Port | Source | Why |
|---|---|---|---|
| SSH | 22 | My IP | Only you can log in |
| HTTP | 80 | Anywhere (0.0.0.0/0) | Reviewers can open the app |

Do not open port 8081. The web app reaches the PHP API over the internal Docker network.

## 2. Log in

In PowerShell, in the folder that has the key file. Replace the address with the instance's public IPv4 address:

```powershell
ssh -i .\nids-capstone.pem ubuntu@PUBLIC_IP
```

If SSH says that the key file permissions are too open, run this once:

```powershell
icacls .\nids-capstone.pem /inheritance:r /grant:r "$($env:USERNAME):(R)"
```

## 3. Install Docker and start the app

On the server:

```bash
git clone --depth 1 --branch capstone https://github.com/Manahilasiff/devops.git nids-capstone
cd nids-capstone
nohup bash deploy/ec2-setup.sh > setup.log 2>&1 &
tail -f setup.log
```

Run it in the background like this. The browser terminal of EC2 Instance Connect can close during the long build, and a script started in the foreground stops with it. If the terminal closes, connect again and run `tail -f ~/nids-capstone/setup.log`.

The script adds swap, installs Docker and Compose from Docker's own repository, writes `.env` with port 80, builds the images and starts them. The build is slow on a small instance.

## 4. Check it

- Open `http://PUBLIC_IP/` in a browser on another network, for example a phone on mobile data.
- Upload `samples/sample_small.csv`. The result must be 191 / 5 / 4 / 0.
- Log out and in again, then run the Ansible playbook on the server: `docker compose run --rm --build ansible`

Take screenshots of the instance page, the security group, `docker compose ps` and the open page. Then fill in the TODO in the deployment section of `paper/main.tex`.

## Updating

```bash
cd nids-capstone && git pull && bash deploy/ec2-setup.sh
```

## Problems

| Symptom | Cause |
|---|---|
| The browser waits forever | Port 80 is missing in the security group, or the address starts with `https://`. Use `http://`. |
| The address stopped working after a restart | The public address changes when an instance is stopped and started. Attach an Elastic IP to keep it. |
| `permission denied` from Docker | Log out and in once, so your user gets the `docker` group. |
| The build is killed | Not enough memory. Check that `swapon --show` lists `/swapfile`. |

## After the demo

Stop the instance to pause it, or terminate it to delete it. Storage and an unused Elastic IP can still be billed while an instance is only stopped. Setting a budget alert under Billing is a good idea.
