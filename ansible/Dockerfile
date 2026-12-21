# Ansible control node. Ansible does not run on Windows, so it runs in its own container,
# the same way on the laptop and on EC2. It reaches the other containers through the Docker socket.
FROM python:3.12-slim
RUN --mount=type=cache,target=/root/.cache/pip \
    pip install --default-timeout=120 --retries 10 ansible-core==2.19.* docker requests \
    && ansible-galaxy collection install community.docker
# Set explicitly: Ansible ignores ansible.cfg in a world-writable folder, which a Windows mount is.
ENV ANSIBLE_CONFIG=/ansible/ansible.cfg
WORKDIR /ansible
