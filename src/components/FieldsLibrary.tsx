import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/Dialog";
import { ConfirmDialog } from "@/components/ConfirmDialog";
import { useAPI } from "@/hooks/useAPI";
import { useToast } from "@/components/Toast";
import type { FieldRecord, TypeRecord } from "@/types";

export function FieldsLibrary() {
  const api = useAPI();
  const toast = useToast();
  const queryClient = useQueryClient();
  const [open, setOpen] = useState(false);
  const [pendingDelete, setPendingDelete] = useState<FieldRecord | null>(null);
  const [form, setForm] = useState({ title: "", type: "text", description: "", context: "default" });

  const { data: fields = [], isLoading } = useQuery({
    queryKey: ["fields"],
    queryFn: () => api.get<FieldRecord[]>("/fields"),
  });
  const { data: types = [] } = useQuery({
    queryKey: ["field-types"],
    queryFn: () => api.get<TypeRecord[]>("/field-types"),
  });

  const createMutation = useMutation({
    mutationFn: () => api.post("/fields", form),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["fields"] });
      setOpen(false);
      toast.push("Field created", "success");
    },
    onError: (error: Error) => toast.push(error.message, "error"),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => api.del(`/fields/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["fields"] });
      toast.push("Field deleted", "success");
    },
  });

  return (
    <div className="spider-boxes-panel">
      <div className="spider-boxes-toolbar">
        <p>Reusable fields can be dropped into any section from the builder.</p>
        <Button onClick={() => setOpen(true)}>New field</Button>
      </div>
      {isLoading ? <p>Loading fields…</p> : null}
      <div className="spider-boxes-card-grid">
        {fields.map((field) => (
          <article key={field.id} className="spider-boxes-card">
            <div>
              <h3>{field.title}</h3>
              <p>
                {field.type} · {field.slug}
              </p>
            </div>
            <Button size="sm" variant="outline" onClick={() => setPendingDelete(field)}>
              Delete
            </Button>
          </article>
        ))}
      </div>
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Create field</DialogTitle>
          </DialogHeader>
          <div className="spider-boxes-form-grid">
            <label>
              Title
              <input value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
            </label>
            <label>
              Type
              <select value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                {types.map((type) => (
                  <option key={type.type} value={type.type}>
                    {type.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="span-2">
              Description
              <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </label>
          </div>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="outline" onClick={() => setOpen(false)}>
              Cancel
            </Button>
            <Button disabled={!form.title} onClick={() => createMutation.mutate()}>
              Create
            </Button>
          </div>
        </DialogContent>
      </Dialog>
      <ConfirmDialog
        open={!!pendingDelete}
        title="Delete field"
        message={`Delete “${pendingDelete?.title}”?`}
        onOpenChange={(next) => !next && setPendingDelete(null)}
        onConfirm={() => pendingDelete && deleteMutation.mutate(pendingDelete.id)}
      />
    </div>
  );
}
