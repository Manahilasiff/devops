# Ansible control node. Ansible does not run on Windows, so it runs in its own container,
# the same way on the laptop and on EC2. It reaches the other containers through the Docker socket.
FROM python:3.12-slim
RUN --mount=type=cache,target=/root/.cache/pip \
    pip install --default-timeout=120 --retries 10 ansible-core==2.19.* docker requests
# A separate layer with retries, so a dropped connection does not repeat the step above.
RUN for try in 1 2 3 4 5; do \
        ansible-galaxy collection install --timeout 120 community.docker && exit 0; sleep 5; \
    done; exit 1
# Set explicitly: Ansible ignores ansible.cfg in a world-writable folder, which a Windows mount is.
ENV ANSIBLE_CONFIG=/ansible/ansible.cfg
WORKDIR /ansible
