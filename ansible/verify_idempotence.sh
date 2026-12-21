#!/bin/sh
# Runs the playbook twice. The second run must change nothing.
set -e
ansible-playbook install_monitoring.yml
echo "========== second run =========="
ansible-playbook install_monitoring.yml | tee /tmp/second.txt
test "$(grep -c 'changed=0 ' /tmp/second.txt)" -eq 3
echo "Idempotent: the second run changed nothing in all 3 containers."
